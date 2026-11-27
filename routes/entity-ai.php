<?php

declare(strict_types=1);

use EntityAi\Http\Controllers\AiChatController;
use EntityAi\Http\Controllers\AiHealthController;
use EntityAi\Http\Controllers\AiMetricsController;
use Illuminate\Support\Facades\Route;

Route::prefix(ltrim((string) config('entity-ai.routes.prefix', 'api/ai'), '/'))
    ->middleware((array) config('entity-ai.routes.middleware', ['web', 'auth']))
    ->name('entity-ai.')
    ->group(function (): void {
        Route::post('/stream', [AiChatController::class, 'stream'])->name('stream');
        Route::post('/approvals/resume', [AiChatController::class, 'resumeApprovals'])->name('approvals.resume');
        Route::get('/conversations', [AiChatController::class, 'conversations'])->name('conversations');
        Route::get('/conversations/{conversationId}/messages', [AiChatController::class, 'messages'])->name('conversations.messages');
        Route::get('/admin/metrics', AiMetricsController::class)->name('metrics');
        Route::get('/health', AiHealthController::class)->name('health');
    });
