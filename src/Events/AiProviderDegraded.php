<?php

declare(strict_types=1);

namespace EntityAi\Events;

class AiProviderDegraded
{
    public function __construct(
        public readonly string $provider,
        public readonly string $reason,
    ) {}
}
