<?php

declare(strict_types=1);

use EntityAi\Support\Audit\RecordAiUsageListener;
use EntityAi\Support\Cost\AiCostService;
use EntityAi\Support\Failover\AiFailoverService;
use EntityAi\Support\Failover\LogAiFailoverListener;
use EntityAi\Tests\Support\Fakes\FakeAuthorizer;
use EntityAi\Tests\Support\Fakes\FakeStreamingAgent;
use EntityAi\Tests\Support\Fakes\FakeUsageRecorder;
use Laravel\Ai\Contracts\Providers\TextProvider;
use Laravel\Ai\Events\AgentPrompted;
use Laravel\Ai\Events\ProviderFailedOver;
use Laravel\Ai\Exceptions\FailoverableException;
use Laravel\Ai\Prompts\AgentPrompt;
use Laravel\Ai\Providers\Provider;
use Laravel\Ai\Responses\AgentResponse;
use Laravel\Ai\Responses\Data\Meta;
use Laravel\Ai\Responses\Data\TextUsage;

it('records agent usage through the recorder contract', function () {
    $recorder = new FakeUsageRecorder;
    $listener = new RecordAiUsageListener($recorder, new AiCostService($recorder, new FakeAuthorizer), app(\Illuminate\Auth\AuthManager::class));

    $provider = Mockery::mock(TextProvider::class);
    $provider->shouldReceive('name')->andReturn('openai');

    $prompt = new AgentPrompt(
        new FakeStreamingAgent,
        'hello',
        [],
        $provider,
        'gpt-test',
        invocationId: 'inv-1',
    );
    $response = new AgentResponse('inv-1', 'answer', new TextUsage(100, 50, 20, 5, 7), new Meta('openai', 'gpt-test'));

    $listener->agentPrompted(new AgentPrompted('inv-1', $prompt, $response));

    expect($recorder->records)->toHaveCount(1)
        ->and($recorder->records[0]->operation)->toBe('agent_prompt')
        ->and($recorder->records[0]->promptTokens)->toBe(100)
        ->and($recorder->records[0]->metadata['cache_read_tokens'])->toBe(20)
        ->and($recorder->records[0]->metadata['reasoning_tokens'])->toBe(7);
});

it('falls back to the agent participant when no http user is authenticated', function () {
    $recorder = new FakeUsageRecorder;
    $listener = new RecordAiUsageListener($recorder, new AiCostService($recorder, new FakeAuthorizer), app(\Illuminate\Auth\AuthManager::class));

    $participant = (object) ['id' => 'actor-9'];
    $agent = (new FakeStreamingAgent)->forUser($participant);

    $provider = Mockery::mock(TextProvider::class);
    $provider->shouldReceive('name')->andReturn('openai');

    $prompt = new AgentPrompt(
        $agent,
        'hello',
        [],
        $provider,
        'gpt-test',
        invocationId: 'inv-2',
    );
    $response = new AgentResponse('inv-2', 'answer', new TextUsage(10, 5, 0, 0, 0), new Meta('openai', 'gpt-test'));

    $listener->agentPrompted(new AgentPrompted('inv-2', $prompt, $response));

    expect($recorder->records)->toHaveCount(1)
        ->and($recorder->records[0]->actor)->toBe($participant);
});

it('marks a provider degraded when laravel ai fails over', function () {
    config()->set('entity-ai.failover.cache_prefix', 'entity-ai:test:listener:');
    $failover = app(AiFailoverService::class);

    $provider = Mockery::mock(Provider::class);
    $provider->shouldReceive('name')->andReturn('openai');
    $exception = new class('rate limited') extends RuntimeException implements FailoverableException {};

    (new LogAiFailoverListener($failover))->handle(new ProviderFailedOver($provider, 'gpt-test', $exception));

    expect($failover->isDegraded('openai'))->toBeTrue();
});
