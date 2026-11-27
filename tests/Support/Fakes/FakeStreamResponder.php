<?php

declare(strict_types=1);

namespace EntityAi\Tests\Support\Fakes;

use EntityAi\Contracts\StreamResponder;
use Illuminate\Http\Response;
use Laravel\Ai\Responses\StreamableAgentResponse;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class FakeStreamResponder implements StreamResponder
{
    /** @var array<string, mixed> */
    public array $meta = [];

    public int $calls = 0;

    public function respond(StreamableAgentResponse $response, array $meta = []): SymfonyResponse
    {
        $this->calls++;
        $this->meta = $meta;

        return new Response('sse');
    }
}
