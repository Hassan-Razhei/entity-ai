<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $tableName = (string) config('entity-ai.tables.usage_logs', 'ai_usage_logs');

        if (Schema::hasTable($tableName)) {
            return;
        }

        Schema::create($tableName, function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('invocation_id', 64)->nullable()->index();
            $table->string('actor_type', 100)->nullable();
            $table->string('actor_id')->nullable();
            $table->string('conversation_id', 36)->nullable()->index();
            $table->string('operation', 40)->index();
            $table->string('agent_class')->nullable();
            $table->string('provider', 50)->index();
            $table->string('model', 100)->index();
            $table->unsignedInteger('input_tokens')->default(0);
            $table->unsignedInteger('output_tokens')->default(0);
            $table->unsignedInteger('cache_read_tokens')->default(0);
            $table->unsignedInteger('reasoning_tokens')->default(0);
            $table->unsignedInteger('total_tokens')->default(0);
            $table->decimal('estimated_cost_usd', 12, 6)->default(0);
            $table->timestamps();

            $table->index(['actor_type', 'actor_id', 'created_at'], 'entity_ai_usage_actor_date_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists((string) config('entity-ai.tables.usage_logs', 'ai_usage_logs'));
    }
};
