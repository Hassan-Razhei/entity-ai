<?php

declare(strict_types=1);

namespace EntityAi\Contracts;

/**
 * Translates opaque type/identifier pairs from an HTTP request into host
 * application objects, and back again. No package code assumes Eloquent.
 */
interface ResolvesAiEntity
{
    public function resolve(?string $type, ?string $identifier): ?object;

    public function type(object $entity): string;

    public function identifier(object $entity): string;

    public function title(object $entity): ?string;

    public function supports(string $type): bool;
}
