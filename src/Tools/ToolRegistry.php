<?php

declare(strict_types=1);

namespace EntityAi\Tools;

use EntityAi\Contracts\ToolRegistry as ToolRegistryContract;
use EntityAi\Exceptions\InvalidAgentException;
use Illuminate\Contracts\Foundation\Application;

class ToolRegistry implements ToolRegistryContract
{
    /** @var array<string, object|class-string|callable> */
    protected array $tools = [];

    /** @param array<string, object|class-string|callable> $tools */
    public function __construct(protected Application $app, array $tools = [])
    {
        foreach ($tools as $name => $tool) {
            $this->register((string) $name, $tool);
        }
    }

    public function register(string $name, $tool): void
    {
        $this->tools[$name] = $tool;
    }

    public function resolve(string $name): object
    {
        $registered = $this->tools[$name] ?? null;

        if ($registered === null) {
            throw new InvalidAgentException("No AI tool registered as [{$name}].");
        }

        $tool = is_string($registered) ? $this->app->make($registered) : (is_callable($registered) && ! is_object($registered) ? $registered() : $registered);

        if (! is_object($tool)) {
            throw new InvalidAgentException("Registration [{$name}] does not resolve to an object.");
        }

        return $tool;
    }

    public function has(string $name): bool
    {
        return isset($this->tools[$name]);
    }

    public function all(): array
    {
        return $this->tools;
    }
}
