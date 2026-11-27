<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $tableName = (string) config('entity-ai.tables.chunks', 'content_chunks');
        $dimensions = (int) config('entity-ai.rag.dimensions', 1536);
        $isPgsql = DB::getDriverName() === 'pgsql';

        if (! Schema::hasTable($tableName)) {
            Schema::create($tableName, function (Blueprint $table) use ($dimensions, $isPgsql) {
                $table->uuid('id')->primary();
                $table->string('document_id')->index();
                $table->string('title')->nullable();
                $table->string('entity_type')->nullable();
                $table->string('entity_id')->nullable();
                $table->unsignedInteger('chunk_index');
                $table->text('hierarchy_path')->nullable();
                $table->text('content');
                $table->text('normalized_content')->default('');

                if ($isPgsql) {
                    $table->tsvector('search_vector')->nullable();
                    $table->vector('embedding', $dimensions)->nullable();
                } else {
                    // Portable fallback: JSON-encoded floats, compared in PHP.
                    $table->text('embedding')->nullable();
                }

                $table->unsignedInteger('estimated_tokens')->default(0);
                $table->string('embedding_model', 100)->nullable();
                $table->string('content_hash', 64)->index();
                $table->json('metadata')->nullable();
                $table->timestamps();

                $table->unique(['document_id', 'chunk_index'], 'entity_ai_chunks_doc_chunk_unique');
            });
        }

        if (! $isPgsql) {
            return;
        }

        try {
            DB::statement("CREATE INDEX IF NOT EXISTS entity_ai_chunks_search_vector_gin ON {$tableName} USING gin (search_vector)");
        } catch (Throwable) {
            // tsvector index is an optimization; searches still work without it.
        }

        if ($this->pgvectorAvailable()) {
            try {
                DB::statement("CREATE INDEX IF NOT EXISTS ".config('entity-ai.rag.hnsw_index_name', 'entity_ai_chunks_embedding_hnsw_idx')." ON {$tableName} USING hnsw (embedding vector_cosine_ops)");
            } catch (Throwable) {
                // Older pgvector versions may not support HNSW; exact search remains available.
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists((string) config('entity-ai.tables.chunks', 'content_chunks'));
    }

    protected function pgvectorAvailable(): bool
    {
        try {
            return DB::table('pg_extension')->where('extname', 'vector')->exists();
        } catch (Throwable) {
            return false;
        }
    }
};
