<?php

declare(strict_types=1);

use EntityAi\Agents\AgentRegistry;
use EntityAi\Exceptions\InvalidAgentException;
use EntityAi\Tests\Support\Fakes\FakeStreamingAgent;
use EntityAi\Tools\ToolRegistry;

it('resolves class-string agents, instances and mode fallbacks', function () {
    config()->set('entity-ai.agents.default_mode', 'research');

    $registry = new AgentRegistry(app(), [
        'research' => FakeStreamingAgent::class,
    ], [
        'custom' => new FakeStreamingAgent,
    ]);

    expect($registry->resolve('custom'))->toBeInstanceOf(FakeStreamingAgent::class)
        ->and($registry->forMode('research'))->toBeInstanceOf(FakeStreamingAgent::class)
        ->and($registry->forMode('unknown'))->toBeInstanceOf(FakeStreamingAgent::class)
        ->and($registry->has('custom'))->toBeTrue();
});

it('rejects unknown agent registrations', function () {
    $registry = new AgentRegistry(app(), [], []);

    expect(fn () => $registry->resolve('missing'))->toThrow(InvalidAgentException::class);
});

it('resolves registered tools as objects', function () {
    $tool = (object) ['name' => 'search'];
    $registry = new ToolRegistry(app(), ['search' => $tool]);

    expect($registry->resolve('search'))->toBe($tool)
        ->and($registry->has('search'))->toBeTrue()
        ->and($registry->all())->toHaveKey('search');
});
