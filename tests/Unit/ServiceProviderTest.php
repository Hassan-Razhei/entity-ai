<?php

declare(strict_types=1);

use EntityAi\Contracts\AgentRegistry;
use EntityAi\Contracts\AiAuditRecorder;
use EntityAi\Contracts\AiUsageRecorder;
use EntityAi\Contracts\AuthorizesAi;
use EntityAi\Contracts\ChunkStore;
use EntityAi\Contracts\ConversationStore;
use EntityAi\Contracts\EmbeddingProvider;
use EntityAi\Contracts\ProvidesIndexableContent;
use EntityAi\Contracts\ResolvesAiEntity;
use EntityAi\Contracts\StreamResponder;
use EntityAi\Contracts\ToolRegistry;
use EntityAi\EntityAiManager;
use EntityAi\Facades\EntityAi;
use EntityAi\Tests\Support\Fakes\FakeAuthorizer;

it('binds every public contract and the manager', function () {
    $contracts = [
        AuthorizesAi::class,
        ResolvesAiEntity::class,
        ProvidesIndexableContent::class,
        ChunkStore::class,
        EmbeddingProvider::class,
        ConversationStore::class,
        AiAuditRecorder::class,
        AiUsageRecorder::class,
        AgentRegistry::class,
        ToolRegistry::class,
        StreamResponder::class,
    ];

    foreach ($contracts as $contract) {
        expect(app($contract))->toBeInstanceOf($contract);
    }

    expect(app('entity-ai'))->toBeInstanceOf(EntityAiManager::class)
        ->and(EntityAi::config('rag.rrf_k'))->toBe(60);
});

it('honours configured contract overrides', function () {
    config()->set('entity-ai.contracts.authorizer', FakeAuthorizer::class);
    app()->forgetInstance(AuthorizesAi::class);

    expect(app(AuthorizesAi::class))->toBeInstanceOf(FakeAuthorizer::class);
});
