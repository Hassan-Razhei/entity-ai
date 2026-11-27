<?php

declare(strict_types=1);

namespace EntityAi\Tests\Support\Fakes;

use EntityAi\Contracts\AiUsageRecorder;
use EntityAi\Support\Cost\UsageRecord;

class FakeUsageRecorder implements AiUsageRecorder
{
    /** @var list<UsageRecord> */
    public array $records = [];

    public function record(UsageRecord $usage): void
    {
        $this->records[] = $usage;
    }

    public function hasRecord(string $invocationId, string $operation): bool
    {
        foreach ($this->records as $record) {
            if (($record->metadata['invocation_id'] ?? null) === $invocationId && $record->operation === $operation) {
                return true;
            }
        }

        return false;
    }

    public function tokensOn(?object $actor, string $date): int
    {
        return array_sum(array_map(fn (UsageRecord $record) => $record->totalTokens(), $this->records));
    }
}
