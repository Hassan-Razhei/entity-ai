<?php

declare(strict_types=1);

namespace EntityAi\Support\Cost;

final readonly class UsageRecord
{
    /**
     * @param  array<string, mixed>  $metadata
     */
    public function __construct(
        public int $promptTokens = 0,
        public int $completionTokens = 0,
        public ?string $provider = null,
        public ?string $model = null,
        public ?string $operation = null,
        public ?object $actor = null,
        public ?string $conversationId = null,
        public ?float $costUsd = null,
        public array $metadata = [],
    ) {}

    public function totalTokens(): int
    {
        return $this->promptTokens + $this->completionTokens;
    }
}
