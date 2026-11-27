<?php

declare(strict_types=1);

namespace EntityAi\Contracts;

use Laravel\Ai\Responses\StreamableAgentResponse;
use Symfony\Component\HttpFoundation\Response;

interface StreamResponder
{
    /**
     * Build an SSE response for a streamable agent run.
     *
     * @param  array<string, mixed>  $meta
     */
    public function respond(StreamableAgentResponse $response, array $meta = []): Response;
}
