<?php

declare(strict_types=1);

namespace EntityAi\Tests\Support\Fakes;

use EntityAi\Contracts\AuthorizesAi;

class FakeAuthorizer implements AuthorizesAi
{
    public function __construct(
        public bool $chat = true,
        public bool $studio = true,
        public bool $curate = true,
        public bool $viewEntity = true,
        public bool $editEntity = true,
        public bool $publishEntity = true,
        public bool $budget = true,
        public bool $metrics = true,
        public int $limit = 0,
    ) {}

    public function canChat(?object $actor): bool
    {
        return $this->chat;
    }

    public function canUseStudio(?object $actor): bool
    {
        return $this->studio;
    }

    public function canCurate(?object $actor): bool
    {
        return $this->curate;
    }

    public function canViewEntity(?object $actor, object $entity): bool
    {
        return $this->viewEntity;
    }

    public function canEditEntity(?object $actor, object $entity): bool
    {
        return $this->editEntity;
    }

    public function canPublishEntity(?object $actor, object $entity): bool
    {
        return $this->publishEntity;
    }

    public function isWithinBudget(?object $actor): bool
    {
        return $this->budget;
    }

    public function canViewMetrics(?object $actor): bool
    {
        return $this->metrics;
    }

    public function dailyTokenLimit(?object $actor): int
    {
        return $this->limit;
    }

    public function scopeVisibleEntities(?object $actor, iterable $entities): iterable
    {
        return $entities;
    }
}
