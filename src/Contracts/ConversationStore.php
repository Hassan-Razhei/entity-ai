<?php

declare(strict_types=1);

namespace EntityAi\Contracts;

use EntityAi\Conversations\ConversationContext;

/**
 * Stores conversation metadata and messages. The default implementation uses
 * a configurable table; hosts may replace it with their own persistence.
 */
interface ConversationStore
{
    /**
     * @return array<string, mixed>|null
     */
    public function find(string $id): ?array;

    /**
     * @return array<string, mixed>
     */
    public function create(ConversationContext $context, string $title = ''): array;

    public function updateContext(string $conversationId, ConversationContext $context): bool;

    /**
     * @param  array<string, mixed>  $message
     */
    public function appendMessage(string $conversationId, array $message): void;

    /**
     * @return list<array<string, mixed>>
     */
    public function messages(string $conversationId): array;

    /**
     * @return list<array<string, mixed>>
     */
    public function recentFor(?object $actor, int $limit = 20): array;

    public function touch(string $conversationId): void;
}
