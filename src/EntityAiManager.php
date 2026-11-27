<?php

declare(strict_types=1);

namespace EntityAi;

use EntityAi\Contracts\AgentRegistry as AgentRegistryContract;
use EntityAi\Contracts\AiAuditRecorder;
use EntityAi\Contracts\AiUsageRecorder;
use EntityAi\Contracts\AuthorizesAi;
use EntityAi\Contracts\ChunkStore;
use EntityAi\Contracts\ConversationStore;
use EntityAi\Contracts\EmbeddingProvider;
use EntityAi\Contracts\ProvidesIndexableContent;
use EntityAi\Contracts\ResolvesAiEntity;
use EntityAi\Contracts\StreamResponder;
use EntityAi\Contracts\ToolRegistry as ToolRegistryContract;
use EntityAi\Conversations\ConversationService;
use EntityAi\Rag\HybridSearchService;
use EntityAi\Rag\IndexingService;
use EntityAi\Support\Cost\AiCostService;
use EntityAi\Support\Failover\AiFailoverService;
use Illuminate\Contracts\Foundation\Application;

/**
 * Single entry point for the SDK. Mirrors the EntityStreamer manager pattern.
 */
class EntityAiManager
{
    public function __construct(protected Application $app) {}

    public function agents(): AgentRegistryContract
    {
        return $this->app->make(AgentRegistryContract::class);
    }

    public function tools(): ToolRegistryContract
    {
        return $this->app->make(ToolRegistryContract::class);
    }

    public function indexer(): IndexingService
    {
        return $this->app->make(IndexingService::class);
    }

    public function search(): HybridSearchService
    {
        return $this->app->make(HybridSearchService::class);
    }

    public function conversations(): ConversationService
    {
        return $this->app->make(ConversationService::class);
    }

    public function failover(): AiFailoverService
    {
        return $this->app->make(AiFailoverService::class);
    }

    public function cost(): AiCostService
    {
        return $this->app->make(AiCostService::class);
    }

    public function authorizer(): AuthorizesAi
    {
        return $this->app->make(AuthorizesAi::class);
    }

    public function entities(): ResolvesAiEntity
    {
        return $this->app->make(ResolvesAiEntity::class);
    }

    public function content(): ProvidesIndexableContent
    {
        return $this->app->make(ProvidesIndexableContent::class);
    }

    public function audit(): AiAuditRecorder
    {
        return $this->app->make(AiAuditRecorder::class);
    }

    public function usage(): AiUsageRecorder
    {
        return $this->app->make(AiUsageRecorder::class);
    }

    public function chunks(): ChunkStore
    {
        return $this->app->make(ChunkStore::class);
    }

    public function embeddings(): EmbeddingProvider
    {
        return $this->app->make(EmbeddingProvider::class);
    }

    public function stream(): StreamResponder
    {
        return $this->app->make(StreamResponder::class);
    }

    public function conversationStore(): ConversationStore
    {
        return $this->app->make(ConversationStore::class);
    }

    public function config(?string $key = null, mixed $default = null): mixed
    {
        if ($key === null) {
            return $this->app->make('config')->get('entity-ai');
        }

        return $this->app->make('config')->get('entity-ai.'.$key, $default);
    }
}
