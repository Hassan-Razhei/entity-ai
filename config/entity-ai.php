<?php

declare(strict_types=1);

use EntityAi\Models\AiUsageLog;
use EntityAi\Models\ContentChunk;

return [

    /*
    |--------------------------------------------------------------------------
    | Switch & routes
    |--------------------------------------------------------------------------
    |
    | Routes are opt-in: either publish routes/entity-ai.php into the host app,
    | or set routes.enabled to true to have the package load them. The host
    | always owns authentication middleware.
    |
    */

    'enabled' => env('ENTITY_AI_ENABLED', true),

    'routes' => [
        'enabled' => env('ENTITY_AI_ROUTES_ENABLED', false),
        'prefix' => env('ENTITY_AI_ROUTE_PREFIX', 'api/ai'),
        'middleware' => ['web', 'auth'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Host boundaries (contracts)
    |--------------------------------------------------------------------------
    |
    | Every entry may be a concrete instance, a class-string or a container
    | binding. Null means "use the package default". The host application
    | should override these for its own actors, entities and permissions.
    |
    */

    'contracts' => [
        'authorizer' => null,          // EntityAi\Contracts\AuthorizesAi
        'entity_resolver' => null,     // EntityAi\Contracts\ResolvesAiEntity
        'content_provider' => null,    // EntityAi\Contracts\ProvidesIndexableContent
        'audit_recorder' => null,      // EntityAi\Contracts\AiAuditRecorder
        'usage_recorder' => null,      // EntityAi\Contracts\AiUsageRecorder
        'conversation_store' => null,  // EntityAi\Contracts\ConversationStore
        'chunk_store' => null,         // EntityAi\Contracts\ChunkStore
        'embedding_provider' => null,  // EntityAi\Contracts\EmbeddingProvider
        'stream_responder' => null,    // EntityAi\Contracts\StreamResponder
    ],

    /*
    |--------------------------------------------------------------------------
    | Generic models and table names
    |--------------------------------------------------------------------------
    */

    'models' => [
        'chunk' => ContentChunk::class,
        'usage_log' => AiUsageLog::class,
    ],

    'tables' => [
        'conversations' => env('ENTITY_AI_CONVERSATIONS_TABLE', 'agent_conversations'),
        'messages' => env('ENTITY_AI_MESSAGES_TABLE', 'agent_conversation_messages'),
        'chunks' => env('ENTITY_AI_CHUNKS_TABLE', 'content_chunks'),
        'usage_logs' => env('ENTITY_AI_USAGE_TABLE', 'ai_usage_logs'),
        // Hosts with an existing "node_slug" column may override this.
        'context_key_column' => env('ENTITY_AI_CONTEXT_KEY_COLUMN', 'context_key'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Agents & tools
    |--------------------------------------------------------------------------
    |
    | The package ships no domain agents. Hosts register their own agents and
    | tools via config or EntityAi::agents()->register(...) at boot time.
    |
    */

    'agents' => [
        'default_mode' => env('ENTITY_AI_DEFAULT_MODE', 'research'),
        // Mode used when a caller sets `studio_mode` but omits `agent_mode`.
        'studio_mode' => env('ENTITY_AI_STUDIO_MODE', 'studio'),
        'plain_text' => [
            'instructions' => env('ENTITY_AI_AGENT_INSTRUCTIONS', 'You are a helpful assistant. Answer concisely.'),
        ],
        'modes' => [
            // 'research' => \App\Ai\Agents\MyResearchAgent::class,
            // 'plain_text' => \EntityAi\Agents\Examples\PlainTextAgent::class,
        ],
        'registry' => [],
    ],

    'tools' => [
        'registry' => [],
    ],

    /*
    |--------------------------------------------------------------------------
    | Streaming
    |--------------------------------------------------------------------------
    */

    'stream' => [
        'max_prompt_chars' => 8000,
        'conversation_id_length' => 36,
        'include_conversation_meta' => true,
        'include_done_frame' => true,
        'headers' => [
            'Cache-Control' => 'no-cache, no-transform',
            'Content-Type' => 'text/event-stream; charset=UTF-8',
            'X-Accel-Buffering' => 'no',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Failover (chat models only)
    |--------------------------------------------------------------------------
    |
    | Embeddings are deliberately NOT failed over: a different provider means
    | a different vector space and would corrupt an existing HNSW index.
    |
    */

    /**
     * Optional provider registry when the host does not use laravel/ai's
     * config/ai.php. Entries need a "key" (or "url" for local Ollama).
     */
    'providers' => [],

    'failover' => [
        'enabled' => env('ENTITY_AI_FAILOVER_ENABLED', true),
        'cooldown_seconds' => env('ENTITY_AI_FAILOVER_COOLDOWN_SECONDS', 60),
        'cache_store' => env('ENTITY_AI_FAILOVER_CACHE_STORE'),
        'cache_prefix' => 'entity-ai:provider_degraded:',
        'text_chain' => [
            'gemini' => env('ENTITY_AI_FAILOVER_GEMINI_MODEL', 'gemini-3.8-flash'),
            'openrouter' => env('ENTITY_AI_FAILOVER_OPENROUTER_MODEL', 'google/gemini-2.5-flash'),
            'anthropic' => env('ENTITY_AI_FAILOVER_ANTHROPIC_MODEL', 'claude-sonnet-4-5'),
            'openai' => env('ENTITY_AI_FAILOVER_OPENAI_MODEL', 'gpt-4o-mini'),
        ],
        'failover_only_chat' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Cost & budgets
    |--------------------------------------------------------------------------
    */

    'cost' => [
        'pricing_per_million_usd' => [
            'gemini-3.8-flash' => ['input' => 0.15, 'output' => 0.60, 'cache_read' => 0.0375],
            'gemini-3.1-flash-lite' => ['input' => 0.075, 'output' => 0.30, 'cache_read' => 0.01875],
            'gemini-embedding-2' => ['input' => 0.02, 'output' => 0.0, 'cache_read' => 0.0],
        ],
        'default_rate' => ['input' => 0.20, 'output' => 0.80, 'cache_read' => 0.05],
        'enforce_daily_limits' => env('ENTITY_AI_ENFORCE_DAILY_LIMITS', true),
        'default_daily_tokens' => env('ENTITY_AI_DAILY_LIMIT_DEFAULT', 50000),
    ],

    /*
    |--------------------------------------------------------------------------
    | RAG
    |--------------------------------------------------------------------------
    */

    'rag' => [
        'auto_index' => env('ENTITY_AI_AUTO_INDEX', false),
        'queue' => env('ENTITY_AI_QUEUE', 'ai'),
        'index_delay_seconds' => env('ENTITY_AI_INDEX_DELAY_SECONDS', 45),
        'dimensions' => env('ENTITY_AI_EMBEDDINGS_DIMENSIONS', 1536),
        'embedding_provider' => env('ENTITY_AI_EMBEDDINGS_PROVIDER'),
        'embedding_model' => env('ENTITY_AI_EMBEDDINGS_MODEL'),
        'chunk_max_chars' => 1200,
        'chunk_overlap_chars' => 180,
        'min_similarity' => 0.45,
        'candidate_multiplier' => 3,
        'max_results' => 20,
        'rrf_k' => 60,
        'text_search_locale' => 'simple',
        'hnsw_index_name' => 'entity_ai_chunks_embedding_hnsw_idx',
        'stop_words' => [
            'ما', 'من', 'في', 'علي', 'عن', 'الي', 'هل', 'كيف', 'متي', 'اين',
            'او', 'ثم', 'ان', 'لا', 'لم', 'لن', 'قد', 'مع', 'هذا', 'هذه',
            'ذلك', 'تلك', 'الذي', 'التي', 'كان', 'يكون', 'كل', 'اي',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Events
    |--------------------------------------------------------------------------
    |
    | Package listeners are registered by the service provider. Hosts that
    | persist usage or audit records elsewhere can disable them and bind their
    | own listeners or contract implementations.
    |
    */

    'events' => [
        'record_usage' => env('ENTITY_AI_RECORD_USAGE', true),
        'log_failover' => env('ENTITY_AI_LOG_FAILOVER', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | Health & metrics
    |--------------------------------------------------------------------------
    */

    'health' => [
        'require_authorization' => env('ENTITY_AI_HEALTH_REQUIRE_AUTH', false),
        'check_hnsw_index' => env('ENTITY_AI_HEALTH_CHECK_HNSW', true),
    ],

    'metrics' => [
        'period_days' => env('ENTITY_AI_METRICS_DAYS', 30),
    ],
];
