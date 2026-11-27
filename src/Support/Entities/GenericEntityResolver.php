<?php

declare(strict_types=1);

namespace EntityAi\Support\Entities;

use EntityAi\Contracts\ResolvesAiEntity;

/**
 * Best-effort generic resolver. Hosts should override it when their entities
 * are looked up by slug or any other domain-specific identifier.
 */
class GenericEntityResolver implements ResolvesAiEntity
{
    public function resolve(?string $type, ?string $identifier): ?object
    {
        return null;
    }

    public function type(object $entity): string
    {
        if (method_exists($entity, 'getMorphClass')) {
            return (string) $entity->getMorphClass();
        }

        return $entity::class;
    }

    public function identifier(object $entity): string
    {
        if (method_exists($entity, 'getKey') && $entity->getKey() !== null) {
            return (string) $entity->getKey();
        }

        if (isset($entity->id) && is_scalar($entity->id)) {
            return (string) $entity->id;
        }

        return '';
    }

    public function title(object $entity): ?string
    {
        if (method_exists($entity, 'getAttribute')) {
            $title = $entity->getAttribute('title');

            return is_scalar($title) ? (string) $title : null;
        }

        return isset($entity->title) && is_scalar($entity->title) ? (string) $entity->title : null;
    }

    public function supports(string $type): bool
    {
        return false;
    }
}
