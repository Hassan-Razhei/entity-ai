<?php

declare(strict_types=1);

namespace EntityAi\Streaming;

use EntityAi\Contracts\StreamResponder;
use Laravel\Ai\Responses\StreamableAgentResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * SSE framing compatible with the reference architecture:
 * `data: <event JSON>` frames, a trailing `conversation_meta` frame and `[DONE]`.
 */
class DefaultStreamResponder implements StreamResponder
{
    public function respond(StreamableAgentResponse $response, array $meta = []): StreamedResponse
    {
        return response()->stream(function () use ($response, $meta): \Generator {
            foreach ($response as $event) {
                yield 'data: '.json_encode(
                    $event->toArray(),
                    JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR,
                )."\n\n";
            }

            $conversationId = $meta['conversation_id'] ?? $response->conversationId;

            if ((bool) config('entity-ai.stream.include_conversation_meta', true) && $conversationId !== null) {
                yield 'data: '.json_encode([
                    'type' => 'conversation_meta',
                    'conversation_id' => $conversationId,
                ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)."\n\n";
            }

            if ((bool) config('entity-ai.stream.include_done_frame', true)) {
                yield "data: [DONE]\n\n";
            }
        }, 200, (array) config('entity-ai.stream.headers', [
            'Cache-Control' => 'no-cache, no-transform',
            'Content-Type' => 'text/event-stream; charset=UTF-8',
            'X-Accel-Buffering' => 'no',
        ]));
    }
}
