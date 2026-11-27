<?php

declare(strict_types=1);

namespace EntityAi\Conversations;

use EntityAi\Contracts\ConversationStore;
use EntityAi\Support\Actors\ActorIdentity;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DatabaseConversationStore implements ConversationStore
{
    public function find(string $id): ?array
    {
        $row = DB::table($this->conversations())->where('id', $id)->first();

        return $row ? (array) $row : null;
    }

    public function create(ConversationContext $context, string $title = ''): array
    {
        $id = (string) Str::uuid7();
        $now = now();

        DB::table($this->conversations())->insert([
            'id' => $id,
            'participant_type' => ActorIdentity::type($context->actor),
            'participant_id' => ActorIdentity::id($context->actor),
            'title' => $title,
            'entity_type' => $context->entityType,
            'entity_id' => $context->entityId,
            $this->contextKeyColumn() => $context->metadata['context_key'] ?? $context->metadata['node_slug'] ?? null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return $this->find($id) ?? ['id' => $id];
    }

    public function updateContext(string $conversationId, ConversationContext $context): bool
    {
        $updated = DB::table($this->conversations())
            ->where('id', $conversationId)
            ->update([
                'entity_type' => $context->entityType,
                'entity_id' => $context->entityId,
                $this->contextKeyColumn() => $context->metadata['context_key'] ?? $context->metadata['node_slug'] ?? null,
                'updated_at' => now(),
            ]);

        return $updated > 0;
    }

    public function appendMessage(string $conversationId, array $message): void
    {
        $now = now();
        $actor = $message['actor'] ?? null;

        DB::table($this->messagesTable())->insert([
            'id' => (string) ($message['id'] ?? Str::uuid7()),
            'conversation_id' => $conversationId,
            'participant_type' => ActorIdentity::type($actor),
            'participant_id' => ActorIdentity::id($actor),
            'agent' => (string) ($message['agent'] ?? 'default'),
            'role' => (string) ($message['role'] ?? 'user'),
            'content' => (string) ($message['content'] ?? ''),
            'attachments' => json_encode($message['attachments'] ?? [], JSON_THROW_ON_ERROR),
            'steps' => json_encode($message['steps'] ?? [], JSON_THROW_ON_ERROR),
            'usage' => json_encode($message['usage'] ?? [], JSON_THROW_ON_ERROR),
            'meta' => json_encode($message['meta'] ?? [], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'status' => (string) ($message['status'] ?? 'complete'),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $this->touch($conversationId);
    }

    public function messages(string $conversationId): array
    {
        return DB::table($this->messagesTable())
            ->where('conversation_id', $conversationId)
            ->orderBy('created_at')
            ->orderBy('id')
            ->get()
            ->map(fn ($row) => (array) $row)
            ->all();
    }

    public function recentFor(?object $actor, int $limit = 20): array
    {
        return DB::table($this->conversations())
            ->where('participant_type', ActorIdentity::type($actor))
            ->where('participant_id', ActorIdentity::id($actor))
            ->orderByDesc('updated_at')
            ->limit($limit)
            ->get()
            ->map(fn ($row) => (array) $row)
            ->all();
    }

    public function touch(string $conversationId): void
    {
        DB::table($this->conversations())
            ->where('id', $conversationId)
            ->update(['updated_at' => now()]);
    }

    protected function conversations(): string
    {
        return (string) config('entity-ai.tables.conversations', 'agent_conversations');
    }

    protected function messagesTable(): string
    {
        return (string) config('entity-ai.tables.messages', 'agent_conversation_messages');
    }

    protected function contextKeyColumn(): string
    {
        return (string) config('entity-ai.tables.context_key_column', 'context_key');
    }
}
