<?php

declare(strict_types=1);

use EntityAi\Streaming\DefaultStreamResponder;
use Laravel\Ai\Responses\Data\Meta;
use Laravel\Ai\Responses\Data\TextUsage;
use Laravel\Ai\Responses\StreamableAgentResponse;
use Laravel\Ai\Streaming\Events\StreamEnd;
use Laravel\Ai\Streaming\Events\TextDelta;

it('emits sdk events, conversation metadata and the done sentinel', function () {
    config()->set('entity-ai.stream.include_done_frame', true);

    $delta = new TextDelta('e-1', 'm-1', 'مرحبا', 1);
    $end = new StreamEnd('e-2', 'stop', new TextUsage(10, 5), 2);
    $delta->invocationId = 'inv-1';
    $end->invocationId = 'inv-1';

    $stream = new StreamableAgentResponse('inv-1', function () use ($delta, $end) {
        yield $delta;
        yield $end;
    }, new Meta);
    $stream->withinConversation('conv-123');

    $response = (new DefaultStreamResponder)->respond($stream);

    // Laravel's stream response flushes the inner buffer for each chunk.
    ob_start();
    ob_start();
    $response->sendContent();
    ob_end_clean();
    $body = ob_get_clean();

    expect($body)->toContain('"type":"text_delta"')
        ->and($body)->toContain('"type":"stream_end"')
        ->and($body)->toContain('"type":"conversation_meta"')
        ->and($body)->toContain('"conversation_id":"conv-123"')
        ->and($body)->toContain('data: [DONE]');
});
