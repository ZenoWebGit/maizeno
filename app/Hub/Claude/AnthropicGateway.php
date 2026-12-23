<?php

namespace App\Hub\Claude;

use Anthropic\Beta\Messages\BetaJSONOutputFormat;
use Anthropic\Beta\Messages\BetaMessage;
use Anthropic\Beta\Messages\BetaOutputConfig;
use Anthropic\Beta\Messages\BetaTextBlock;
use Anthropic\Beta\Messages\BetaWebSearchTool20260318;
use Anthropic\Client;
use GuzzleHttp\Client as GuzzleClient;
use JsonException;
use Throwable;

class AnthropicGateway implements ClaudeGateway
{
    private const FALLBACK_BETA = 'server-side-fallback-2026-07-01';

    public function __construct(private ?Client $client = null) {}

    public function send(ClaudeRequest $request): ClaudeResponse
    {
        $settings = config("hub.claude.steps.{$request->step}");

        if (! is_array($settings)) {
            throw new ClaudeException("Passo sconosciuto: {$request->step}.");
        }

        $messages = [['role' => 'user', 'content' => $request->user]];
        $inputTokens = 0;
        $outputTokens = 0;
        $searches = 0;
        $attempts = 0;

        do {
            $message = $this->create($request, $settings, $messages);

            $inputTokens += $message->usage->inputTokens
                + (int) $message->usage->cacheCreationInputTokens
                + (int) $message->usage->cacheReadInputTokens;
            $outputTokens += $message->usage->outputTokens;
            $searches += (int) $message->usage->serverToolUse?->webSearchRequests;

            if ($message->stopReason !== 'pause_turn') {
                break;
            }

            // A long server-side search turn was paused: send it back unchanged to let it continue.
            $messages[] = ['role' => 'assistant', 'content' => $message->content];
        } while (++$attempts <= config('hub.claude.max_continuations'));

        if ($message->stopReason !== 'end_turn') {
            throw new ClaudeException("Risposta non utilizzabile al passo {$request->step}: {$this->describeStop($message)}.");
        }

        $text = $this->lastText($message);

        if ($text === '') {
            throw new ClaudeException("Risposta vuota al passo {$request->step}.");
        }

        return new ClaudeResponse(
            text: $text,
            data: $request->schema === null ? null : $this->decode($text, $request->step),
            model: $message->model,
            inputTokens: $inputTokens,
            outputTokens: $outputTokens,
            searches: $searches,
        );
    }

    /**
     * @param  array<string, mixed>  $settings
     * @param  list<array<string, mixed>>  $messages
     */
    private function create(ClaudeRequest $request, array $settings, array $messages): BetaMessage
    {
        $arguments = [
            'maxTokens' => $settings['max_tokens'],
            'messages' => $messages,
            'model' => config('hub.claude.model'),
            'system' => $this->system($request),
            'thinking' => ['type' => 'adaptive'],
            'outputConfig' => $request->schema === null
                ? BetaOutputConfig::with(effort: $settings['effort'])
                : BetaOutputConfig::with(effort: $settings['effort'], format: BetaJSONOutputFormat::with(schema: $request->schema)),
        ];

        if ($request->searchDomains !== []) {
            $arguments['tools'] = [
                BetaWebSearchTool20260318::with(
                    allowedDomains: $request->searchDomains,
                    maxUses: $settings['max_searches'] ?? 5,
                ),
            ];
        }

        if (config('hub.claude.fallbacks')) {
            // If the model declines a request, the API retries it on its default substitute model.
            $arguments['betas'] = [self::FALLBACK_BETA];
            $arguments['fallbacks'] = 'default';
        }

        try {
            return $this->client()->beta->messages->create(...$arguments);
        } catch (ClaudeException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            throw new ClaudeException("Chiamata a Claude fallita al passo {$request->step}: {$exception->getMessage()}", previous: $exception);
        }
    }

    /**
     * Two cached blocks: the instructions, the same for a whole shop, then what a group of products shares.
     *
     * @return list<array<string, mixed>>
     */
    private function system(ClaudeRequest $request): array
    {
        $blocks = [['type' => 'text', 'text' => $request->system, 'cacheControl' => ['type' => 'ephemeral']]];

        if (filled($request->context)) {
            $blocks[] = ['type' => 'text', 'text' => $request->context, 'cacheControl' => ['type' => 'ephemeral']];
        }

        return $blocks;
    }

    private function client(): Client
    {
        if ($this->client !== null) {
            return $this->client;
        }

        $apiKey = config('hub.claude.api_key');

        if (blank($apiKey)) {
            throw new ClaudeException('Chiave di Claude non configurata: imposta ANTHROPIC_API_KEY nel file .env del server.');
        }

        return $this->client = new Client(
            apiKey: $apiKey,
            requestOptions: [
                'transporter' => new GuzzleClient(['timeout' => (float) config('hub.claude.timeout')]),
            ],
        );
    }

    /**
     * With web search the answer is the last text block: earlier ones are notes written around a search.
     */
    private function lastText(BetaMessage $message): string
    {
        foreach (array_reverse($message->content) as $block) {
            if ($block instanceof BetaTextBlock) {
                return trim($block->text);
            }
        }

        return '';
    }

    /**
     * @return array<string, mixed>
     */
    private function decode(string $text, string $step): array
    {
        try {
            $data = json_decode($text, true, 64, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new ClaudeException("Risposta non in formato JSON al passo {$step}.", previous: $exception);
        }

        if (! is_array($data) || array_is_list($data)) {
            throw new ClaudeException("Risposta JSON inattesa al passo {$step}.");
        }

        return $data;
    }

    private function describeStop(BetaMessage $message): string
    {
        return match ($message->stopReason) {
            'refusal' => 'il modello ha rifiutato la richiesta',
            'max_tokens' => 'risposta troncata per limite di lunghezza',
            'pause_turn' => 'ricerca non conclusa dopo i tentativi previsti',
            'model_context_window_exceeded' => 'richiesta troppo lunga per il modello',
            default => 'motivo di arresto '.($message->stopReason ?? 'assente'),
        };
    }
}
