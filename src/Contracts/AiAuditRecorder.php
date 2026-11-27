<?php

declare(strict_types=1);

namespace EntityAi\Contracts;

interface AiAuditRecorder
{
    /**
     * @param  array<string, mixed>  $arguments
     * @param  array<string, mixed>  $result
     */
    public function recordToolExecution(
        string $tool,
        ?object $actor,
        array $arguments = [],
        array $result = [],
        ?string $conversationId = null,
    ): void;

    /**
     * @param  array<string, mixed>  $context
     */
    public function recordApprovalDecision(
        string $tool,
        string $decision,
        ?object $actor = null,
        array $context = [],
    ): void;

    /**
     * @param  array<string, mixed>  $context
     */
    public function recordEntityMutation(string $action, object $entity, array $context = [], ?object $actor = null): void;
}
