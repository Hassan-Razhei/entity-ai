<?php

declare(strict_types=1);

namespace EntityAi\Support\Cost;

use EntityAi\Contracts\AiUsageRecorder;
use EntityAi\Support\Actors\ActorIdentity;
use Illuminate\Support\Facades\DB;

class DatabaseUsageRecorder implements AiUsageRecorder
{
    public function record(UsageRecord $usage): void
    {
        $actorType = ActorIdentity::type($usage->actor);
        $actorId = ActorIdentity::id($usage->actor);

        DB::table((string) config('entity-ai.tables.usage_logs', 'ai_usage_logs'))->insert([
            'id' => (string) \Illuminate\Support\Str::uuid7(),
            'invocation_id' => $usage->metadata['invocation_id'] ?? null,
            'actor_type' => $actorType,
            'actor_id' => $actorId,
            'conversation_id' => $usage->conversationId,
            'operation' => $usage->operation ?? 'chat',
            'agent_class' => $usage->metadata['agent_class'] ?? null,
            'provider' => $usage->provider ?? 'unknown',
            'model' => $usage->model ?? 'unknown',
            'input_tokens' => $usage->promptTokens,
            'output_tokens' => $usage->completionTokens,
            'cache_read_tokens' => (int) ($usage->metadata['cache_read_tokens'] ?? 0),
            'reasoning_tokens' => (int) ($usage->metadata['reasoning_tokens'] ?? 0),
            'total_tokens' => $usage->totalTokens(),
            'estimated_cost_usd' => $usage->costUsd ?? 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function hasRecord(string $invocationId, string $operation): bool
    {
        return DB::table((string) config('entity-ai.tables.usage_logs', 'ai_usage_logs'))
            ->where('invocation_id', $invocationId)
            ->where('operation', $operation)
            ->exists();
    }

    public function tokensOn(?object $actor, string $date): int
    {
        return (int) DB::table((string) config('entity-ai.tables.usage_logs', 'ai_usage_logs'))
            ->where('actor_type', ActorIdentity::type($actor))
            ->where('actor_id', ActorIdentity::id($actor))
            ->where('created_at', '>=', now()->parse($date)->startOfDay())
            ->where('created_at', '<', now()->parse($date)->addDay()->startOfDay())
            ->sum('total_tokens');
    }
}
