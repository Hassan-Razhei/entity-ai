<?php

declare(strict_types=1);

namespace EntityAi\Contracts;

use Laravel\Ai\Contracts\Agent;

interface AgentRegistry
{
    /**
     * @param  class-string<Agent>|Agent|callable  $agent
     */
    public function register(string $name, $agent): void;

    public function resolve(string $name): Agent;

    public function has(string $name): bool;

    /**
     * Resolve the agent configured for a chat mode (e.g. "research").
     */
    public function forMode(string $mode): Agent;

    /**
     * @return array<string, class-string|Agent|callable>
     */
    public function all(): array;
}
