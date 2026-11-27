<?php

declare(strict_types=1);

namespace EntityAi\Tests\Support\Fakes;

use EntityAi\Contracts\AgentRegistry;
use EntityAi\Exceptions\InvalidAgentException;
use Laravel\Ai\Contracts\Agent;

class FakeAgentRegistry implements AgentRegistry
{
    /** @var array<string, Agent> */
    public array $agents = [];

    public function register(string $name, $agent): void
    {
        if (! $agent instanceof Agent) {
            throw new InvalidAgentException('Fake registry only accepts agents.');
        }

        $this->agents[$name] = $agent;
    }

    public function resolve(string $name): Agent
    {
        return $this->agents[$name] ?? throw new InvalidAgentException("Missing [{$name}].");
    }

    public function has(string $name): bool
    {
        return isset($this->agents[$name]);
    }

    public function forMode(string $mode): Agent
    {
        return $this->resolve($mode);
    }

    public function all(): array
    {
        return $this->agents;
    }
}
