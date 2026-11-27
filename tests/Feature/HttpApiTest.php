<?php

declare(strict_types=1);

use EntityAi\Contracts\AgentRegistry;
use EntityAi\Contracts\AuthorizesAi;
use EntityAi\Contracts\ResolvesAiEntity;
use EntityAi\Contracts\StreamResponder;
use EntityAi\Conversations\ConversationContext;
use EntityAi\Conversations\DatabaseConversationStore;
use EntityAi\Tests\Support\Fakes\FakeAgentRegistry;
use EntityAi\Tests\Support\Fakes\FakeAuthorizer;
use EntityAi\Tests\Support\Fakes\FakeEntityResolver;
use EntityAi\Tests\Support\Fakes\FakeStreamResponder;
use EntityAi\Tests\Support\Fakes\FakeStreamingAgent;
use Illuminate\Foundation\Auth\User;
use Laravel\Ai\Responses\StreamableAgentResponse;

function entityAiTestStream(): StreamableAgentResponse
{
    return new StreamableAgentResponse('inv-1', function () {
        if (false) {
            yield;
        }
    });
}

function entityAiBindAgent(FakeAgentRegistry $registry): FakeStreamingAgent
{
    $agent = new FakeStreamingAgent(entityAiTestStream());
    $registry->register('research', $agent);
    $registry->register('studio', $agent);
    app()->instance(AgentRegistry::class, $registry);

    return $agent;
}

beforeEach(function () {
    $resolver = new FakeEntityResolver;
    $resolver->entities['thing:thing-1'] = (object) [
        'type' => 'thing',
        'id' => 'thing-1',
        'title' => 'A test entity',
    ];

    app()->instance(AuthorizesAi::class, new FakeAuthorizer);
    app()->instance(ResolvesAiEntity::class, $resolver);
    app()->instance(StreamResponder::class, new FakeStreamResponder);
});

it('streams through injected agents and responders', function () {
    $registry = new FakeAgentRegistry;
    $agent = entityAiBindAgent($registry);

    $response = $this->postJson('/api/ai/stream', [
        'prompt' => 'What is this?',
        'entity_type' => 'thing',
        'entity_identifier' => 'thing-1',
        'agent_mode' => 'research',
    ]);

    $response->assertOk()->assertSee('sse', false);
    expect($agent->streamCalls)->toHaveCount(1)
        ->and(app(StreamResponder::class)->calls)->toBe(1);
});

it('selects the configured studio agent for the legacy studio_mode flag', function () {
    $registry = new FakeAgentRegistry;
    $research = new FakeStreamingAgent(entityAiTestStream());
    $studio = new FakeStreamingAgent(entityAiTestStream());
    $registry->register('research', $research);
    $registry->register('studio', $studio);
    app()->instance(AgentRegistry::class, $registry);

    $this->postJson('/api/ai/stream', [
        'prompt' => 'hello',
        'studio_mode' => true,
    ])->assertOk();

    expect($studio->streamCalls)->toHaveCount(1)
        ->and($research->streamCalls)->toBe([]);
});

it('rejects a stream when the authorizer denies chat', function () {
    app()->instance(AuthorizesAi::class, new FakeAuthorizer(chat: false));
    entityAiBindAgent(new FakeAgentRegistry);

    $this->postJson('/api/ai/stream', ['prompt' => 'hello'])
        ->assertForbidden();
});

it('resumes approvals for an owned conversation', function () {
    $actor = new User;
    $actor->id = 1;
    $this->actingAs($actor);

    $store = new DatabaseConversationStore;
    $conversation = $store->create(new ConversationContext(actor: $actor));
    $agent = entityAiBindAgent(new FakeAgentRegistry);

    $this->postJson('/api/ai/approvals/resume', [
        'conversation_id' => $conversation['id'],
        'decisions' => [
            'tool-1' => ['approved' => true],
        ],
    ])->assertOk();

    expect($agent->streamCalls)->toHaveCount(1);
});

it('exposes config-driven health and metrics endpoints', function () {
    $this->getJson('/api/ai/health')->assertStatus(503)
        ->assertJsonPath('healthy', false);

    $this->getJson('/api/ai/admin/metrics')->assertOk()
        ->assertJsonPath('ai_metrics.period_days', 30);
});
