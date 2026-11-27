<?php

declare(strict_types=1);

namespace EntityAi\Conversations;

final readonly class ConversationContext
{
    /**
     * @param  array<string, mixed>  $metadata
     */
    public function __construct(
        public ?string $id = null,
        public ?object $actor = null,
        public ?object $entity = null,
        public ?string $entityType = null,
        public ?string $entityId = null,
        public ?string $mode = null,
        public array $metadata = [],
    ) {}
}
