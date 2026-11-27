<?php

declare(strict_types=1);

use EntityAi\Conversations\ConversationService;
use EntityAi\Conversations\DatabaseConversationStore;
use EntityAi\Tests\Support\Fakes\FakeAuthorizer;
use EntityAi\Tests\Support\Fakes\FakeEntityResolver;

it('creates, owns and reads conversations without application models', function () {
    $actor = (object) ['id' => 7];
    $store = new DatabaseConversationStore;
    $service = new ConversationService($store, new FakeAuthorizer, new FakeEntityResolver);
    $context = new \EntityAi\Conversations\ConversationContext(
        actor: $actor,
        entityType: 'thing',
        entityId: 'thing-1',
        metadata: ['context_key' => 'node-1'],
    );

    $conversation = $store->create($context, 'Test');
    $id = $conversation['id'];

    expect($service->findOwned($context, $id))->not->toBeNull()
        ->and($service->continueOrStart($id, $context))->toBe($id)
        ->and($service->continueOrStart('not-a-conversation', $context))->toBeNull();

    $store->appendMessage($id, ['actor' => $actor, 'role' => 'user', 'content' => 'hello']);

    expect($service->messagesFor($context, $id))->toHaveCount(1)
        ->and($service->listFor($context))->not->toBeEmpty();
});
