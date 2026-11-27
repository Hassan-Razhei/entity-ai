<?php

declare(strict_types=1);

namespace EntityAi\Contracts;

/**
 * Authorization and budget boundary. The host application implements this;
 * the package never imports application guards, roles or policies.
 */
interface AuthorizesAi
{
    public function canChat(?object $actor): bool;

    public function canUseStudio(?object $actor): bool;

    public function canCurate(?object $actor): bool;

    public function canViewEntity(?object $actor, object $entity): bool;

    public function canEditEntity(?object $actor, object $entity): bool;

    public function canPublishEntity(?object $actor, object $entity): bool;

    public function isWithinBudget(?object $actor): bool;

    public function canViewMetrics(?object $actor): bool;

    /**
     * Daily token allowance for the actor. Zero means "unlimited".
     */
    public function dailyTokenLimit(?object $actor): int;

    /**
     * Filter an iterable of entities down to those visible to the actor.
     *
     * @param  iterable<object>  $entities
     * @return iterable<object>
     */
    public function scopeVisibleEntities(?object $actor, iterable $entities): iterable;
}
