<?php

declare(strict_types=1);

namespace EntityAi\Tests\Support\Fakes;

use EntityAi\Contracts\ResolvesAiEntity;

class FakeEntityResolver implements ResolvesAiEntity
{
    /** @var array<string, object> */
    public array $entities = [];

    public function resolve(?string $type, ?string $identifier): ?object
    {
        if ($type === null || $identifier === null) {
            return null;
        }

        return $this->entities["{$type}:{$identifier}"] ?? null;
    }

    public function type(object $entity): string
    {
        return $entity->type ?? 'thing';
    }

    public function identifier(object $entity): string
    {
        return (string) ($entity->id ?? '');
    }

    public function title(object $entity): ?string
    {
        return $entity->title ?? null;
    }

    public function supports(string $type): bool
    {
        return true;
    }
}
