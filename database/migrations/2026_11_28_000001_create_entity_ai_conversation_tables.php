<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $conversations = (string) config('entity-ai.tables.conversations', 'agent_conversations');
        $messages = (string) config('entity-ai.tables.messages', 'agent_conversation_messages');

        if (! Schema::hasTable($conversations)) {
            Schema::create($conversations, function (Blueprint $table) {
                $table->string('id', 36)->primary();
                $table->string('participant_type')->nullable();
                $table->string('participant_id')->nullable();
                $table->string('title')->default('');
                $table->timestamps();

                $table->index(['participant_type', 'participant_id', 'updated_at'], 'entity_ai_participant_updated_idx');
            });
        }

        if (! Schema::hasTable($messages)) {
            Schema::create($messages, function (Blueprint $table) {
                $table->string('id', 36)->primary();
                $table->string('conversation_id', 36)->index('entity_ai_msg_conversation_idx');
                $table->string('participant_type')->nullable();
                $table->string('participant_id')->nullable();
                $table->string('agent')->default('default');
                $table->string('role', 25);
                $table->text('content')->default('');
                $table->text('attachments')->default('[]');
                $table->longText('steps')->default('[]');
                $table->text('usage')->default('[]');
                $table->text('meta')->default('[]');
                $table->string('status', 25)->default('complete');
                $table->timestamps();

                $table->index(['conversation_id', 'updated_at'], 'entity_ai_msg_conversation_updated_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists((string) config('entity-ai.tables.messages', 'agent_conversation_messages'));
        Schema::dropIfExists((string) config('entity-ai.tables.conversations', 'agent_conversations'));
    }
};
