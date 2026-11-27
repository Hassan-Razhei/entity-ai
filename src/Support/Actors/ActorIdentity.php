<?php

declare(strict_types=1);

namespace EntityAi\Support\Actors;

/**
 * Extracts scalar identity information from any host actor object without
 * assuming Eloquent, a User model, or a particular role enum.
 */
final class ActorIdentity
{
    public static function type(?object $actor): string
    {
        if ($actor === null) {
            return 'guest';
        }

        if (method_exists($actor, 'getMorphClass')) {
            return (string) $actor->getMorphClass();
        }

        return $actor::class;
    }

    public static function id(?object $actor): ?string
    {
        if ($actor === null) {
            return null;
        }

        if (method_exists($actor, 'getKey')) {
            $key = $actor->getKey();

            return $key === null ? null : (string) $key;
        }

        foreach (['id', 'uuid', 'slug'] as $property) {
            if (isset($actor->{$property}) && is_scalar($actor->{$property})) {
                return (string) $actor->{$property};
            }
        }

        return null;
    }
}
