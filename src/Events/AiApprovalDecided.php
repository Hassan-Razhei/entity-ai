<?php

declare(strict_types=1);

namespace EntityAi\Events;

class AiApprovalDecided
{
    /**
     * @param  array<string, mixed>  $context
     */
    public function __construct(
        public readonly string $tool,
        public readonly string $decision,
        public readonly ?object $actor,
        public readonly array $context = [],
    ) {}
}
