<?php

declare(strict_types=1);

namespace EntityAi\Tests\Support\Fakes;

use Laravel\Ai\Approvals\Decisions;
use Laravel\Ai\Concerns\RemembersConversations as RemembersConversationsTrait;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\AgentInput;
use Laravel\Ai\Contracts\RemembersConversations;
use Laravel\Ai\Enums\Lab;
use Laravel\Ai\Messages\UserMessage;
use Laravel\Ai\Promptable;
use Laravel\Ai\Responses\StreamableAgentResponse;
use Stringable;

class FakeStreamingAgent implements Agent, RemembersConversations
{
    use Promptable, RemembersConversationsTrait;

    /** @var list<array<string, mixed>> */
    public array $streamCalls = [];

    public function __construct(protected ?StreamableAgentResponse $response = null) {}

    public function instructions(): Stringable|string
    {
        return 'You are a test agent.';
    }

    public function stream(
        AgentInput|UserMessage|Decisions|string $prompt,
        array $attachments = [],
        Lab|array|string|null $provider = null,
        ?string $model = null,
        ?int $timeout = null,
    ): StreamableAgentResponse {
        $this->streamCalls[] = [
            'prompt' => $prompt,
            'provider' => $provider,
        ];

        return $this->response ?? new StreamableAgentResponse('fake', function () {
            if (false) {
                yield;
            }
        });
    }

    public function maxConversationMessages(): int
    {
        return 20;
    }
}
