<?php

declare(strict_types=1);

namespace EntityAi\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class EntityAiDoctorCommand extends Command
{
    protected $signature = 'entity-ai:doctor';

    protected $description = 'Check the Entity AI package infrastructure without assuming Entity domain tables.';

    public function handle(): int
    {
        $checks = [
            'PHP >= 8.3' => version_compare(PHP_VERSION, '8.3.0', '>='),
            'PostgreSQL driver' => DB::getDriverName() === 'pgsql',
            'pgvector extension' => $this->pgvectorAvailable(),
        ];

        $tables = [
            'conversations' => (string) config('entity-ai.tables.conversations', 'agent_conversations'),
            'messages' => (string) config('entity-ai.tables.messages', 'agent_conversation_messages'),
            'chunks' => (string) config('entity-ai.tables.chunks', 'content_chunks'),
            'usage_logs' => (string) config('entity-ai.tables.usage_logs', 'ai_usage_logs'),
        ];

        foreach ($tables as $key => $table) {
            $checks["table: {$table} ({$key})"] = Schema::hasTable($table);
        }

        $checks['configured text provider'] = $this->hasConfiguredProvider();
        $checks['HNSW index'] = $this->hnswIndexExists($tables['chunks']);

        $failed = false;
        foreach ($checks as $label => $ok) {
            $this->line(sprintf('  <%s>%s</> %s', $ok ? 'info' : 'error', $ok ? 'PASS' : 'FAIL', $label));
            $failed = $failed || ! $ok;
        }

        if ($failed) {
            $this->error('Entity AI infrastructure check failed.');

            return self::FAILURE;
        }

        $this->info('Entity AI infrastructure check passed.');

        return self::SUCCESS;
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
        if (DB::getDriverName() !== 'pgsql') {
            return false;
        }

        try {
            return DB::table('pg_indexes')
                ->where('tablename', $table)
                ->where('indexname', (string) config('entity-ai.rag.hnsw_index_name', 'entity_ai_chunks_embedding_hnsw_idx'))
                ->exists();
        } catch (Throwable) {
            return false;
        }
    }

    protected function hasConfiguredProvider(): bool
    {
        $default = (string) config('ai.default', 'openai');
        $providers = (array) config('entity-ai.providers', []);
        $providers = $providers === [] ? (array) config('ai.providers', []) : $providers;

        $config = $providers[$default] ?? null;

        if (! is_array($config)) {
            return false;
        }

        return filled($config['key'] ?? null) || filled($config['url'] ?? null);
    }
}
