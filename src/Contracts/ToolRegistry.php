<?php

declare(strict_types=1);

namespace EntityAi\Contracts;

interface ToolRegistry
{
    /**
     * @param  object|class-string|callable  $tool
     */
    public function register(string $name, $tool): void;

    public function resolve(string $name): object;

    public function has(string $name): bool;

    /**
     * @return array<string, object|string>
     */
    public function all(): array;
}
