<?php

declare(strict_types=1);

namespace EntityAi\Contracts;

use EntityAi\Support\Cost\UsageRecord;

interface AiUsageRecorder
{
    public function record(UsageRecord $usage): void;

    /**
     * Idempotency guard for SDK events that may be dispatched more than once.
     */
    public function hasRecord(string $invocationId, string $operation): bool;

    /**
     * Tokens consumed by an actor on the given UTC date (Y-m-d).
     */
    public function tokensOn(?object $actor, string $date): int;
}
