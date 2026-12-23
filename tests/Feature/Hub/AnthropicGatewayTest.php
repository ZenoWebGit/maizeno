<?php

namespace Tests\Feature\Hub;

use Anthropic\Client;
use App\Hub\Claude\AnthropicGateway;
use App\Hub\Claude\ClaudeException;
use App\Hub\Claude\ClaudeRequest;
use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Tests\TestCase;

/**
 * No real call is made: the HTTP layer of the SDK is replaced, so these tests
 * check the request the hub builds and how it reads the answers.
 */
class AnthropicGatewayTest extends TestCase
{
    /** @var list<array<string, mixed>> */
    private array $history = [];

    public function test_structured_request_carries_model_effort_schema_cache_and_fallback(): void
    {
        $gateway = $this->gateway([$this->message([['type' => 'text', 'text' => '{"score":90,"reasons":[]}']])]);
        $schema = ['type' => 'object', 'properties' => ['score' => ['type' => 'integer']], 'required' => ['score'], 'additionalProperties' => false];

        $response = $gateway->send(new ClaudeRequest('evaluate', 'Istruzioni', 'Dati', $schema));

        $this->assertSame(['score' => 90, 'reasons' => []], $response->data);
        $this->assertSame(160, $response->inputTokens);
        $this->assertSame(40, $response->outputTokens);

        $body = $this->body(0);
        $this->assertSame('claude-opus-5-5', $body['model']);
        $this->assertSame(config('hub.claude.steps.evaluate.max_tokens'), $body['max_tokens']);
        $this->assertSame(['type' => 'adaptive'], $body['thinking']);
        $this->assertSame('low', $body['output_config']['effort']);
        $this->assertSame('json_schema', $body['output_config']['format']['type']);
        $this->assertSame($schema, $body['output_config']['format']['schema']);
        $this->assertSame('Istruzioni', $body['system'][0]['text']);
        $this->assertSame(['type' => 'ephemeral'], $body['system'][0]['cache_control']);
        $this->assertCount(1, $body['system']);
        $this->assertSame([['role' => 'user', 'content' => 'Dati']], $body['messages']);
        $this->assertSame('default', $body['fallbacks']);
        $this->assertArrayNotHasKey('tools', $body);
        $this->assertStringContainsString('server-side-fallback-2026-07-01', $this->history[0]['request']->getHeaderLine('anthropic-beta'));
    }

    public function test_research_request_limits_web_search_to_the_given_domains(): void
    {
        $gateway = $this->gateway([$this->message([['type' => 'text', 'text' => 'Composizione: 100% cotone (https://example.com/p)']])]);

        $response = $gateway->send(new ClaudeRequest('research', 'Istruzioni', 'Dati', searchDomains: ['example.com']));

        $this->assertNull($response->data);
        $this->assertStringContainsString('100% cotone', $response->text);

        $tool = $this->body(0)['tools'][0];
        $this->assertSame('web_search_20260318', $tool['type']);
        $this->assertSame('web_search', $tool['name']);
        $this->assertSame(['example.com'], $tool['allowed_domains']);
        $this->assertSame(config('hub.claude.steps.research.max_searches'), $tool['max_uses']);
        $this->assertArrayNotHasKey('format', $this->body(0)['output_config']);
    }

    public function test_fallback_can_be_switched_off(): void
    {
        config(['hub.claude.fallbacks' => false]);
        $gateway = $this->gateway([$this->message([['type' => 'text', 'text' => 'ok']])]);

        $gateway->send(new ClaudeRequest('research', 'Istruzioni', 'Dati'));

        $this->assertArrayNotHasKey('fallbacks', $this->body(0));
        $this->assertStringNotContainsString('server-side-fallback', $this->history[0]['request']->getHeaderLine('anthropic-beta'));
    }

    public function test_a_paused_search_turn_is_sent_back_and_the_last_text_is_the_answer(): void
    {
        $gateway = $this->gateway([
            $this->message([['type' => 'text', 'text' => 'Cerco la pagina.']], 'pause_turn'),
            $this->message([['type' => 'text', 'text' => 'Appunto intermedio'], ['type' => 'text', 'text' => 'Risposta finale']]),
        ]);

        $response = $gateway->send(new ClaudeRequest('research', 'Istruzioni', 'Dati', searchDomains: ['example.com']));

        $this->assertSame('Risposta finale', $response->text);
        $this->assertSame(320, $response->inputTokens);
        $this->assertCount(2, $this->history);

        $messages = $this->body(1)['messages'];
        $this->assertCount(2, $messages);
        $this->assertSame('assistant', $messages[1]['role']);
        $this->assertSame('Cerco la pagina.', $messages[1]['content'][0]['text']);
        $this->assertSame($this->body(0)['tools'], $this->body(1)['tools']);
    }

    public function test_shared_material_travels_as_a_second_cached_block_after_the_instructions(): void
    {
        $gateway = $this->gateway([$this->message([['type' => 'text', 'text' => '{"name":"Felpa"}']])]);

        $gateway->send(new ClaudeRequest('write', 'Istruzioni', 'Dati', ['type' => 'object'], context: 'Schede di esempio'));

        $body = $this->body(0);
        $this->assertSame(['Istruzioni', 'Schede di esempio'], array_column($body['system'], 'text'));
        $this->assertSame(['type' => 'ephemeral'], $body['system'][1]['cache_control']);
        $this->assertSame([['role' => 'user', 'content' => 'Dati']], $body['messages']);
    }

    public function test_a_refusal_is_not_parsed(): void
    {
        $gateway = $this->gateway([$this->message([['type' => 'text', 'text' => 'Non posso.']], 'refusal')]);

        $this->expectException(ClaudeException::class);
        $this->expectExceptionMessage('rifiutato');

        $gateway->send(new ClaudeRequest('write', 'Istruzioni', 'Dati', ['type' => 'object']));
    }

    public function test_a_truncated_answer_is_not_parsed(): void
    {
        $gateway = $this->gateway([$this->message([['type' => 'text', 'text' => '{"name":"Cam']], 'max_tokens')]);

        $this->expectException(ClaudeException::class);
        $this->expectExceptionMessage('troncata');

        $gateway->send(new ClaudeRequest('write', 'Istruzioni', 'Dati', ['type' => 'object']));
    }

    public function test_an_answer_that_is_not_json_is_rejected_when_a_schema_was_requested(): void
    {
        $gateway = $this->gateway([$this->message([['type' => 'text', 'text' => 'Ecco la scheda']])]);

        $this->expectException(ClaudeException::class);
        $this->expectExceptionMessage('JSON');

        $gateway->send(new ClaudeRequest('write', 'Istruzioni', 'Dati', ['type' => 'object']));
    }

    public function test_an_api_error_becomes_a_hub_exception(): void
    {
        $gateway = $this->gateway([new Response(400, ['content-type' => 'application/json'], json_encode([
            'type' => 'error',
            'error' => ['type' => 'invalid_request_error', 'message' => 'bad request'],
        ]))]);

        $this->expectException(ClaudeException::class);
        $this->expectExceptionMessage('Chiamata a Claude fallita');

        $gateway->send(new ClaudeRequest('write', 'Istruzioni', 'Dati', ['type' => 'object']));
    }

    public function test_without_a_key_no_call_is_attempted(): void
    {
        config(['hub.claude.api_key' => null]);

        $this->expectException(ClaudeException::class);
        $this->expectExceptionMessage('ANTHROPIC_API_KEY');

        (new AnthropicGateway)->send(new ClaudeRequest('write', 'Istruzioni', 'Dati'));
    }

    /**
     * @param  list<Response>  $responses
     */
    private function gateway(array $responses): AnthropicGateway
    {
        $stack = HandlerStack::create(new MockHandler($responses));
        $stack->push(Middleware::history($this->history));

        return new AnthropicGateway(new Client(
            apiKey: 'not-a-real-key',
            requestOptions: ['transporter' => new GuzzleClient(['handler' => $stack]), 'maxRetries' => 0],
        ));
    }

    /**
     * @param  list<array<string, mixed>>  $content
     */
    private function message(array $content, string $stopReason = 'end_turn'): Response
    {
        return new Response(200, ['content-type' => 'application/json'], json_encode([
            'id' => 'msg_test',
            'type' => 'message',
            'role' => 'assistant',
            'model' => 'claude-opus-5-5',
            'content' => array_map(fn (array $block): array => $block + ['citations' => null], $content),
            'stop_reason' => $stopReason,
            'stop_sequence' => null,
            'usage' => [
                'input_tokens' => 100,
                'output_tokens' => 40,
                'cache_creation_input_tokens' => 50,
                'cache_read_input_tokens' => 10,
            ],
        ]));
    }

    /**
     * @return array<string, mixed>
     */
    private function body(int $index): array
    {
        return json_decode((string) $this->history[$index]['request']->getBody(), true);
    }
}
