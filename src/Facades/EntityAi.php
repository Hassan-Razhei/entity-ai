<?php

declare(strict_types=1);

namespace EntityAi\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static \EntityAi\Contracts\AgentRegistry agents()
 * @method static \EntityAi\Contracts\ToolRegistry tools()
 * @method static \EntityAi\Rag\IndexingService indexer()
 * @method static \EntityAi\Rag\HybridSearchService search()
 * @method static \EntityAi\Conversations\ConversationService conversations()
 * @method static \EntityAi\Support\Failover\AiFailoverService failover()
 * @method static \EntityAi\Support\Cost\AiCostService cost()
 * @method static \EntityAi\Contracts\AuthorizesAi authorizer()
 * @method static \EntityAi\Contracts\ResolvesAiEntity entities()
 * @method static \EntityAi\Contracts\ProvidesIndexableContent content()
 * @method static \EntityAi\Contracts\AiAuditRecorder audit()
 * @method static \EntityAi\Contracts\ChunkStore chunks()
 * @method static \EntityAi\Contracts\EmbeddingProvider embeddings()
 * @method static \EntityAi\Contracts\StreamResponder stream()
 * @method static mixed config(?string $key = null, mixed $default = null)
 *
 * @see \EntityAi\EntityAiManager
 */
class EntityAi extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'entity-ai';
    }
}
