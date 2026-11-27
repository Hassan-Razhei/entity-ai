<?php

declare(strict_types=1);

use EntityAi\Support\Cost\AiCostService;
use EntityAi\Support\Cost\UsageRecord;
use EntityAi\Tests\Support\Fakes\FakeAuthorizer;
use EntityAi\Tests\Support\Fakes\FakeUsageRecorder;

it('calculates cost with cached input charged at the cache rate', function () {
    config()->set('entity-ai.cost.pricing_per_million_usd.test-model', [
        'input' => 1.0,
        'output' => 2.0,
        'cache_read' => 0.25,
    ]);

    $service = new AiCostService(new FakeUsageRecorder, new FakeAuthorizer);

    expect($service->calculateCostUsd('test-model', 1_000_000, 500_000, 400_000))
        ->toBe(1.7);
});

it('records usage and derives cost when it was not supplied', function () {
    $recorder = new FakeUsageRecorder;
    $service = new AiCostService($recorder, new FakeAuthorizer);

    $service->recordUsage(new UsageRecord(
        promptTokens: 1_000_000,
        completionTokens: 1_000_000,
        provider: 'openai',
        model: 'default',
        operation: 'agent_stream',
    ));

    expect($recorder->records)->toHaveCount(1)
        ->and($recorder->records[0]->costUsd)->toBe(1.0);
});

it('reads budget decisions from the authorization contract', function () {
    $service = new AiCostService(new FakeUsageRecorder, new FakeAuthorizer(budget: false));

    expect($service->isWithinBudget(null))->toBeFalse();
});
