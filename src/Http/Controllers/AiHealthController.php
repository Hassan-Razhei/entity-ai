<?php

declare(strict_types=1);

namespace EntityAi\Http\Controllers;

use EntityAi\Contracts\AuthorizesAi;
use EntityAi\Support\Failover\AiFailoverService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Infrastructure health check driven entirely by package config: no Entity
 * table names, model classes or hard-coded index names.
 */
class AiHealthController extends Controller
{
    public function __construct(
        protected AuthorizesAi $authorizer,
        protected AiFailoverService $failover,
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        if ((bool) config('entity-ai.health.require_authorization', false)
            && ! $this->authorizer->canViewMetrics($request->user())) {
            abort(403);
        }

        $tables = [
            'conversations' => (string) config('entity-ai.tables.conversations', 'agent_conversations'),
            'messages' => (string) config('entity-ai.tables.messages', 'agent_conversation_messages'),
            'chunks' => (string) config('entity-ai.tables.chunks', 'content_chunks'),
            'usage_logs' => (string) config('entity-ai.tables.usage_logs', 'ai_usage_logs'),
        ];

        $checks = [
            'driver' => DB::getDriverName() === 'pgsql',
            'pgvector_extension' => $this->pgvectorAvailable(),
            'tables' => [],
            'hnsw_index' => true,
        ];

        foreach ($tables as $key => $table) {
            $checks['tables'][$key] = Schema::hasTable($table);
        }

        if ((bool) config('entity-ai.health.check_hnsw_index', true) && $checks['driver']) {
            $checks['hnsw_index'] = $this->hnswIndexExists($tables['chunks']);
        }

        $healthy = $checks['driver']
            && $checks['pgvector_extension']
            && ! in_array(false, $checks['tables'], true)
            && $checks['hnsw_index'];

        return response()->json([
            'healthy' => $healthy,
            'checks' => $checks,
            'providers' => $this->failover->getProviderHealth(),
        ], $healthy ? 200 : 503);
    }

    protected function pgvectorAvailable(): bool
    {
        if (DB::getDriverName() !== 'pgsql') {
            return false;
        }

        try {
            return DB::table('pg_extension')->where('extname', 'vector')->exists();
        } catch (Throwable) {
            return false;
        }
    }

    protected function hnswIndexExists(string $table): bool
    {
        try {
            return DB::table('pg_indexes')
                ->where('tablename', $table)
                ->where('indexname', (string) config('entity-ai.rag.hnsw_index_name', 'entity_ai_chunks_embedding_hnsw_idx'))
                ->exists();
        } catch (Throwable) {
            return false;
        }
    }
}
