<?php

declare(strict_types=1);

namespace EntityAi\Tools\Base\Concerns;

use EntityAi\Contracts\AiAuditRecorder;
use EntityAi\Support\Actors\ActorIdentity;

/**
 * Host tools can use this concern to emit generic audit events instead of
 * writing to application-specific Activity models.
 */
trait RecordsToolAudits
{
    protected function auditTool(string $tool, mixed $request, mixed $result): void
    {
        /** @var AiAuditRecorder $recorder */
        $recorder = app(AiAuditRecorder::class);

        $recorder->recordToolExecution(
            $tool,
            $this->actor ?? null,
            $this->normaliseForAudit($request),
            $this->normaliseForAudit($result),
            $this->conversationId ?? null,
        );
    }

    protected function normaliseForAudit(mixed $value): array
    {
        if (is_array($value)) {
            return $value;
        }

        if (is_object($value) && method_exists($value, 'toArray')) {
            return (array) $value->toArray();
        }

        return ['value' => is_scalar($value) ? $value : ActorIdentity::type(is_object($value) ? $value : null)];
    }
}
