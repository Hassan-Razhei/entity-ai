<?php

declare(strict_types=1);

namespace EntityAi\Jobs;

use EntityAi\Rag\IndexingService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

class DeleteEntityChunksJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public function __construct(
        public readonly string $entityType,
        public readonly string $entityId,
    ) {
        $this->onQueue((string) config('entity-ai.rag.queue', 'ai'));
    }

    public function handle(IndexingService $indexing): void
    {
        $indexing->removeEntity($this->entityType, $this->entityId);
    }
}
