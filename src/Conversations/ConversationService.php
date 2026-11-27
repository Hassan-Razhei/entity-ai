<?php

declare(strict_types=1);

namespace EntityAi\Conversations;

use EntityAi\Contracts\AuthorizesAi;
use EntityAi\Contracts\ConversationStore;
use EntityAi\Contracts\ResolvesAiEntity;
use EntityAi\Support\Actors\ActorIdentity;

class ConversationService
{
    public function __construct(
        protected ConversationStore $store,
        protected AuthorizesAi $authorizer,
        protected ResolvesAiEntity $entities,
    ) {}

    public function findOwned(ConversationContext $context, string $conversationId): ?array
    {
        $conversation = $this->store->find($conversationId);

        if ($conversation === null) {
            return null;
        }

        $owner = ActorIdentity::id($context->actor);
        $recorded = $conversation['participant_id'] ?? null;

        if ($recorded !== null && $owner === null) {
            return null;
        }

        if ($owner !== null && (string) $recorded !== $owner) {
            return null;
        }

        return $conversation;
    }

    /**
     * Validate a supplied conversation id before opening a stream.
     */
    public function continueOrStart(?string $conversationId, ConversationContext $context): ?string
    {
        if ($conversationId === null || $conversationId === '') {
            return null;
        }

        if ($this->findOwned($context, $conversationId) === null) {
            return null;
        }

        return $conversationId;
    }

    /**
     * Attach optional entity/node context once a new conversation id is known.
     */
    public function attachContext(string $conversationId, ConversationContext $context): bool
    {
        if ($context->entity === null && $context->metadata === []) {
            return false;
        }

        $conversation = $this->store->find($conversationId);
        if ($conversation === null) {
            return false;
        }

        return $this->store->updateContext($conversationId, $context);
    }

    /** @return list<array<string, mixed>> */
    public function listFor(ConversationContext $context, int $limit = 20): array
    {
        $conversations = $this->store->recentFor($context->actor, $limit);

        if ($context->entity !== null && ! $this->authorizer->canViewEntity($context->actor, $context->entity)) {
            return [];
        }

        return array_values(array_filter(
            $conversations,
            fn (array $row): bool => $context->entity === null
                || (
                    ($row['entity_type'] ?? null) === $this->entities->type($context->entity)
                    && ($row['entity_id'] ?? null) === $this->entities->identifier($context->entity)
                ),
        ));
    }

    /** @return list<array<string, mixed>>|null */
    public function messagesFor(ConversationContext $context, string $conversationId): ?array
    {
        if ($this->findOwned($context, $conversationId) === null) {
            return null;
        }

        return $this->store->messages($conversationId);
    }
}
