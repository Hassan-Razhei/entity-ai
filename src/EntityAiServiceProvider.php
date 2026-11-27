<?php

declare(strict_types=1);

namespace EntityAi;

use Closure;
use EntityAi\Agents\AgentRegistry;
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
use EntityAi\Console\EntityAiDoctorCommand;
use EntityAi\Conversations\DatabaseConversationStore;
use EntityAi\Rag\DatabaseChunkStore;
use EntityAi\Rag\HybridSearchService;
use EntityAi\Rag\IndexingService;
use EntityAi\Rag\LaravelAiEmbeddingProvider;
use EntityAi\Rag\NullContentProvider;
use EntityAi\Streaming\DefaultStreamResponder;
use EntityAi\Support\Audit\EventAiAuditRecorder;
use EntityAi\Support\Audit\RecordAiUsageListener;
use EntityAi\Support\Auth\AllowAllAuthorizer;
use EntityAi\Support\Cost\AiCostService;
use EntityAi\Support\Cost\DatabaseUsageRecorder;
use EntityAi\Support\Entities\GenericEntityResolver;
use EntityAi\Support\Failover\AiFailoverService;
use EntityAi\Support\Failover\LogAiFailoverListener;
use EntityAi\Support\Text\ArabicTextChunker;
use EntityAi\Support\Text\ArabicTextNormalizer;
use EntityAi\Support\Text\DocumentImportExtractor;
use EntityAi\Support\Text\TiptapDocumentBuilder;
use EntityAi\Tools\ToolRegistry;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;

class EntityAiServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/entity-ai.php', 'entity-ai');

        $this->app->singleton('entity-ai', fn (Application $app): EntityAiManager => new EntityAiManager($app));

        $this->app->singleton(AgentRegistryContract::class, fn (Application $app): AgentRegistry => new AgentRegistry(
            $app,
            (array) config('entity-ai.agents.modes', []),
            (array) config('entity-ai.agents.registry', []),
        ));
        $this->app->alias(AgentRegistryContract::class, AgentRegistry::class);

        $this->app->singleton(ToolRegistryContract::class, fn (Application $app): ToolRegistry => new ToolRegistry(
            $app,
            (array) config('entity-ai.tools.registry', []),
        ));
        $this->app->alias(ToolRegistryContract::class, ToolRegistry::class);

        $this->bindContract('authorizer', AuthorizesAi::class, AllowAllAuthorizer::class);
        $this->bindContract('entity_resolver', ResolvesAiEntity::class, GenericEntityResolver::class);
        $this->bindContract('content_provider', ProvidesIndexableContent::class, NullContentProvider::class);
        $this->bindContract('audit_recorder', AiAuditRecorder::class, EventAiAuditRecorder::class);
        $this->bindContract('usage_recorder', AiUsageRecorder::class, DatabaseUsageRecorder::class);
        $this->bindContract('conversation_store', ConversationStore::class, DatabaseConversationStore::class);
        $this->bindContract('chunk_store', ChunkStore::class, DatabaseChunkStore::class);
        $this->bindContract('embedding_provider', EmbeddingProvider::class, LaravelAiEmbeddingProvider::class);
        $this->bindContract('stream_responder', StreamResponder::class, DefaultStreamResponder::class);

        $this->app->singleton(ArabicTextNormalizer::class);
        $this->app->singleton(ArabicTextChunker::class);
        $this->app->singleton(TiptapDocumentBuilder::class);
        $this->app->singleton(DocumentImportExtractor::class);
        $this->app->singleton(AiFailoverService::class);
        $this->app->singleton(AiCostService::class);
        $this->app->singleton(IndexingService::class);
        $this->app->singleton(HybridSearchService::class);
        $this->app->singleton(ConversationService::class);

        // The reference implementation declared these listeners but never
        // registered them. The package wires them explicitly and keeps them
        // configurable for hosts with their own telemetry.
        if ((bool) config('entity-ai.events.record_usage', true)) {
            $this->app['events']->listen(
                \Laravel\Ai\Events\AgentPrompted::class,
                [RecordAiUsageListener::class, 'agentPrompted'],
            );
            $this->app['events']->listen(
                \Laravel\Ai\Events\AgentStreamed::class,
                [RecordAiUsageListener::class, 'agentStreamed'],
            );
            $this->app['events']->listen(
                \Laravel\Ai\Events\EmbeddingsGenerated::class,
                [RecordAiUsageListener::class, 'embeddingsGenerated'],
            );
        }

        if ((bool) config('entity-ai.events.log_failover', true)) {
            foreach ([
                \Laravel\Ai\Events\ProviderFailedOver::class,
                \Laravel\Ai\Events\AgentFailedOver::class,
            ] as $event) {
                $this->app['events']->listen($event, [LogAiFailoverListener::class, 'handle']);
            }
        }
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([EntityAiDoctorCommand::class]);
        }

        if ((bool) config('entity-ai.routes.enabled', false)) {
            $this->loadRoutesFrom(__DIR__.'/../routes/entity-ai.php');
        }

        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->publishes([
            __DIR__.'/../config/entity-ai.php' => $this->app->configPath('entity-ai.php'),
        ], 'entity-ai-config');

        $this->publishes([
            __DIR__.'/../database/migrations/' => $this->app->databasePath('migrations'),
        ], 'entity-ai-migrations');

        $this->publishes([
            __DIR__.'/../routes/entity-ai.php' => $this->app->basePath('routes/entity-ai.php'),
        ], 'entity-ai-routes');

        $this->publishes([
            __DIR__.'/../resources/js/useAiStream.js' => $this->app->basePath('resources/js/Composables/useAiStream.js'),
        ], 'entity-ai-assets');
    }

    /**
     * Bind a contract to the host override when configured, otherwise to the
     * package default. Values may be instances, class-strings or closures.
     */
    protected function bindContract(string $key, string $contract, string $default): void
    {
        $this->app->singleton($contract, function (Application $app) use ($key, $default) {
            $configured = config("entity-ai.contracts.{$key}");

            if ($configured instanceof Closure) {
                return $configured($app);
            }

            if (is_object($configured)) {
                return $configured;
            }

            if (is_string($configured) && $configured !== '') {
                return $app->make($configured);
            }

            return $app->make($default);
        });

        $this->app->alias($contract, lcfirst($key));
    }
}
