<?php

declare(strict_types=1);

namespace EntityAi\Support\Audit;

use EntityAi\Contracts\AiUsageRecorder;
use EntityAi\Support\Cost\AiCostService;
use EntityAi\Support\Cost\UsageRecord;
use Illuminate\Auth\AuthManager;
use Laravel\Ai\Contracts\RemembersConversations;
use Laravel\Ai\Events\AgentPrompted;
use Laravel\Ai\Events\AgentStreamed;
use Laravel\Ai\Events\EmbeddingsGenerated;
use Laravel\Ai\Responses\Data\TextUsage;
use Laravel\Ai\Responses\EmbeddingsResponse;

/**
 * Generic usage logger. It listens to laravel/ai events and writes through
 * AiUsageRecorder; no Application User model or Activity model is referenced.
 */
class RecordAiUsageListener
{
    public function __construct(
        protected AiUsageRecorder $usage,
        protected AiCostService $cost,
        protected AuthManager $auth,
    ) {}

    public function agentPrompted(AgentPrompted $event): void
    {
        $this->recordAgent($event, 'agent_prompt');
    }

    public function agentStreamed(AgentStreamed $event): void
    {
        $this->recordAgent($event, 'agent_stream');
    }

    public function embeddingsGenerated(EmbeddingsGenerated $event): void
    {
        if ($this->usage->hasRecord($event->invocationId, 'embeddings')) {
            return;
        }

        $usage = $event->response->usage;

        $this->cost->recordUsage(new UsageRecord(
            promptTokens: $usage->inputTokens ?? 0,
            completionTokens: $usage->outputTokens ?? 0,
            provider: $event->provider->name(),
            model: $event->model,
            operation: 'embeddings',
            actor: $this->auth->user(),
            metadata: [
                'invocation_id' => $event->invocationId,
                'inputs' => count($event->prompt->inputs),
            ],
        ));
    }

    protected function recordAgent(AgentPrompted $event, string $operation): void
    {
        if ($this->usage->hasRecord($event->invocationId, $operation)) {
            return;
        }

        $response = $event->response;
        $usage = $response->usage;
        $meta = $response->meta;

        $agent = $event->prompt->agent;

        // Direct prompt() calls have no authenticated HTTP user; the participant
        // attached via forUser()/as() is the generic Laravel AI actor source.
        $actor = match (true) {
            $response instanceof \Laravel\Ai\Responses\StreamedAgentResponse
                && $response->conversationUser !== null => $response->conversationUser,
            $agent instanceof RemembersConversations && $agent->conversationParticipant() !== null
                => $agent->conversationParticipant(),
            default => $this->auth->user(),
        };

        $this->cost->recordUsage(new UsageRecord(
            promptTokens: $usage->inputTokens ?? 0,
            completionTokens: $usage->outputTokens ?? 0,
            provider: $meta->provider ?? $event->prompt->provider->name(),
            model: $meta->model ?? $event->prompt->model,
            operation: $operation,
            actor: $actor,
            conversationId: $response->conversationId,
            metadata: array_filter([
                'invocation_id' => $event->invocationId,
                'agent_class' => $event->prompt->agent::class,
                'cache_read_tokens' => $usage instanceof TextUsage ? $usage->cacheReadInputTokens : null,
                'cache_write_tokens' => $usage instanceof TextUsage ? $usage->cacheWriteInputTokens : null,
                'reasoning_tokens' => $usage instanceof TextUsage ? $usage->reasoningTokens : null,
            ], fn ($value) => $value !== null),
        ));
    }
}
