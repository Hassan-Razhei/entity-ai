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
        $table = (string) config('entity-ai.tables.conversations', 'agent_conversations');

        if (! Schema::hasTable($table)) {
            return;
        }

        Schema::table($table, function (Blueprint $table) {
            if (! Schema::hasColumn($table->getTable(), 'entity_type')) {
                $table->string('entity_type')->nullable();
            }

            if (! Schema::hasColumn($table->getTable(), 'entity_id')) {
                $table->string('entity_id')->nullable();
            }

            if (! Schema::hasColumn($table->getTable(), 'context_key')) {
                $table->string('context_key')->nullable();
            }

            if (DB::getDriverName() !== 'sqlite') {
                $table->index(
                    ['participant_type', 'participant_id', 'entity_type', 'entity_id', 'updated_at'],
                    'entity_ai_participant_entity_idx'
                );
            }
        });
    }

    public function down(): void
    {
        $table = (string) config('entity-ai.tables.conversations', 'agent_conversations');

        if (! Schema::hasTable($table)) {
            return;
        }

        Schema::table($table, function (Blueprint $table) {
            if (DB::getDriverName() !== 'sqlite') {
                $table->dropIndex('entity_ai_participant_entity_idx');
            }

            $table->dropColumn(['entity_type', 'entity_id', 'context_key']);
        });
    }
};
