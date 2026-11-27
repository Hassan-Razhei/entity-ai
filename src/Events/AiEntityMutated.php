<?php

declare(strict_types=1);

namespace EntityAi\Events;

class AiEntityMutated
{
    /**
     * @param  array<string, mixed>  $context
     */
    public function __construct(
        public readonly string $action,
        public readonly object $entity,
        public readonly array $context = [],
        public readonly ?object $actor = null,
    ) {}
}
