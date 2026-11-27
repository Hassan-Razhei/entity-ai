<?php

declare(strict_types=1);

namespace EntityAi\Support\Auth;

use EntityAi\Contracts\AiUsageRecorder;
use EntityAi\Contracts\AuthorizesAi;

/**
 * Permissive default so a fresh installation works without a host policy.
 * Production applications MUST bind their own AuthorizesAi implementation
 * (see README / Entity adapter example).
 */
class AllowAllAuthorizer implements AuthorizesAi
{
    public function __construct(
        protected AiUsageRecorder $usage,
    ) {}

    public function canChat(?object $actor): bool
    {
        return true;
    }

    public function canUseStudio(?object $actor): bool
    {
        return true;
    }

    public function canCurate(?object $actor): bool
    {
        return true;
    }

    public function canViewEntity(?object $actor, object $entity): bool
    {
        return true;
    }

    public function canEditEntity(?object $actor, object $entity): bool
    {
        return true;
    }

    public function canPublishEntity(?object $actor, object $entity): bool
    {
        return true;
    }

    public function canViewMetrics(?object $actor): bool
    {
        return true;
    }

    public function isWithinBudget(?object $actor): bool
    {
        if (! (bool) config('entity-ai.cost.enforce_daily_limits', true)) {
            return true;
        }

        $limit = $this->dailyTokenLimit($actor);

        if ($limit <= 0) {
            return true;
        }

        return $this->usage->tokensOn($actor, now()->toDateString()) < $limit;
    }

    public function dailyTokenLimit(?object $actor): int
    {
        return (int) config('entity-ai.cost.default_daily_tokens', 50000);
    }

    public function scopeVisibleEntities(?object $actor, iterable $entities): iterable
    {
        return $entities;
    }
}
