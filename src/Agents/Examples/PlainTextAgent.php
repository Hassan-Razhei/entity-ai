<?php

declare(strict_types=1);

namespace EntityAi\Agents\Examples;

use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Promptable;
use Stringable;

/**
 * Minimal generic agent so a fresh installation can demo chat/streaming
 * without any Entity domain classes. Register it in entity-ai.agents.modes.
 */
class PlainTextAgent implements Agent
{
    use Promptable;

    public function instructions(): Stringable|string
    {
        return (string) config('entity-ai.agents.plain_text.instructions', 'You are a helpful assistant. Answer concisely.');
    }
}
