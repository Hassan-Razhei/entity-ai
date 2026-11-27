<?php

declare(strict_types=1);

namespace EntityAi\Events;

class AiToolExecuted
{
    /**
     * @param  array<string, mixed>  $arguments
     * @param  array<string, mixed>  $result
     */
    public function __construct(
        public readonly string $tool,
        public readonly ?object $actor,
        public readonly array $arguments = [],
        public readonly array $result = [],
        public readonly ?string $conversationId = null,
    ) {}
}
