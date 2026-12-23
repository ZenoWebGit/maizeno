<?php

namespace Tests\Support;

use App\Hub\Claude\ClaudeGateway;
use App\Hub\Claude\ClaudeRequest;
use App\Hub\Claude\ClaudeResponse;
use RuntimeException;

class FakeClaudeGateway implements ClaudeGateway
{
    /** @var list<ClaudeRequest> */
    public array $requests = [];

    /**
     * @param  array<string, array<string, mixed>|string|callable>  $answers  Answer per step name.
     */
    public function __construct(private array $answers = []) {}

    public function send(ClaudeRequest $request): ClaudeResponse
    {
        $this->requests[] = $request;

        if (! array_key_exists($request->step, $this->answers)) {
            throw new RuntimeException("Nessuna risposta finta per il passo {$request->step}.");
        }

        $answer = $this->answers[$request->step];

        if (is_callable($answer)) {
            $answer = $answer($request);
        }

        return new ClaudeResponse(
            text: is_string($answer) ? $answer : json_encode($answer, JSON_THROW_ON_ERROR),
            data: is_string($answer) ? null : $answer,
            model: 'fake-model',
            inputTokens: 100,
            outputTokens: 50,
        );
    }

    /**
     * @return list<string>
     */
    public function steps(): array
    {
        return array_map(fn (ClaudeRequest $request): string => $request->step, $this->requests);
    }

    public function requestFor(string $step): ?ClaudeRequest
    {
        foreach ($this->requests as $request) {
            if ($request->step === $step) {
                return $request;
            }
        }

        return null;
    }
}
