<?php

declare(strict_types=1);

use EntityAi\Support\Failover\AiFailoverService;

beforeEach(function () {
    config()->set('ai.default', 'openai');
    config()->set('ai.default_for_embeddings', 'gemini');
    config()->set('ai.providers', [
        'openai' => ['key' => 'test-openai'],
        'gemini' => ['key' => 'test-gemini'],
    ]);
    config()->set('entity-ai.failover.text_chain', [
        'gemini' => 'gemini-test',
        'openai' => 'openai-test',
    ]);
    config()->set('entity-ai.failover.cache_prefix', 'entity-ai:test:degraded:');
});

it('orders healthy chat providers before degraded ones', function () {
    $service = app(AiFailoverService::class);
    $service->markDegraded('gemini', 'rate limited');

    expect($service->resolveTextProviders())->toBe([
        'openai' => 'openai-test',
        'gemini' => 'gemini-test',
    ])->and($service->isDegraded('gemini'))->toBeTrue();
});

it('keeps embeddings pinned to the configured embeddings provider', function () {
    expect(app(AiFailoverService::class)->embeddingsProvider())->toBe('gemini');
});

it('returns the bare default provider when failover is disabled', function () {
    config()->set('entity-ai.failover.enabled', false);

    expect(app(AiFailoverService::class)->resolveTextProviders())->toBe('openai');
});
