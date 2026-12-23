<?php

namespace App\Hub\Claude;

/**
 * The single door to Claude: every call of the hub goes through here.
 */
interface ClaudeGateway
{
    /**
     * @throws ClaudeException
     */
    public function send(ClaudeRequest $request): ClaudeResponse;
}
