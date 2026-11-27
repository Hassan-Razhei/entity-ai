<?php

declare(strict_types=1);

namespace EntityAi\Agents;

use EntityAi\Contracts\AgentRegistry as AgentRegistryContract;
use EntityAi\Exceptions\InvalidAgentException;
use Illuminate\Contracts\Foundation\Application;
use Laravel\Ai\Contracts\Agent;

class AgentRegistry implements AgentRegistryContract
{
    /** @var array<string, class-string|Agent|callable> */
    protected array $agents = [];

    /** @param array<string, class-string|Agent|callable> $agents */
    public function __construct(
        protected Application $app,
        protected array $modes = [],
        array $agents = [],
    ) {
        foreach ($agents as $name => $agent) {
            $this->register((string) $name, $agent);
        }
    }

    public function register(string $name, $agent): void
    {
        $this->agents[$name] = $agent;
    }

    public function resolve(string $name): Agent
    {
        $registered = $this->agents[$name] ?? $this->modes[$name] ?? null;

        if ($registered === null) {
            throw new InvalidAgentException("No AI agent registered as [{$name}].");
        }

        $agent = match (true) {
            $registered instanceof Agent => $registered,
            is_string($registered) && ($this->app->make($registered) instanceof Agent) => $this->app->make($registered),
            is_callable($registered) => $registered(),
            default => throw new InvalidAgentException("Registration [{$name}] does not resolve to a Laravel AI agent."),
        };

        if (! $agent instanceof Agent) {
            throw new InvalidAgentException("Registration [{$name}] does not resolve to a Laravel AI agent.");
        }

        return $agent;
    }

    public function has(string $name): bool
    {
        return isset($this->agents[$name]) || isset($this->modes[$name]);
    }

    public function forMode(string $mode): Agent
    {
        $name = $this->modes[$mode] ?? null;

        if (is_string($name) && isset($this->agents[$name])) {
            return $this->resolve($name);
        }

        if ($name !== null && (is_string($name) || is_callable($name))) {
            return $this->resolve($mode);
        }

        $default = (string) config('entity-ai.agents.default_mode', 'research');

        if ($mode !== $default && $this->has($default)) {
            return $this->forMode($default);
        }

        throw new InvalidAgentException("No AI agent configured for mode [{$mode}].");
    }

    public function all(): array
    {
        return $this->agents;
    }
}
