<?php

declare(strict_types=1);

namespace EntityAi\Support\Audit;

use EntityAi\Contracts\AiAuditRecorder;
use EntityAi\Events\AiApprovalDecided;
use EntityAi\Events\AiEntityMutated;
use EntityAi\Events\AiToolExecuted;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * Default audit boundary: emits framework events only. The host decides
 * whether to persist them to Activity logs, versions, webhooks, etc.
 */
class EventAiAuditRecorder implements AiAuditRecorder
{
    public function __construct(protected Dispatcher $events) {}

    public function recordToolExecution(
        string $tool,
        ?object $actor,
        array $arguments = [],
        array $result = [],
        ?string $conversationId = null,
    ): void {
        $this->events->dispatch(new AiToolExecuted($tool, $actor, $arguments, $result, $conversationId));
    }

    public function recordApprovalDecision(
        string $tool,
        string $decision,
        ?object $actor = null,
        array $context = [],
    ): void {
        $this->events->dispatch(new AiApprovalDecided($tool, $decision, $actor, $context));
    }

    public function recordEntityMutation(string $action, object $entity, array $context = [], ?object $actor = null): void
    {
        $this->events->dispatch(new AiEntityMutated($action, $entity, $context, $actor));
    }
}
