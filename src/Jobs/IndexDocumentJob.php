<?php

declare(strict_types=1);

namespace EntityAi\Jobs;

use EntityAi\Rag\IndexableDocument;
use EntityAi\Rag\IndexingService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

class IndexDocumentJob implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public function __construct(
        public readonly IndexableDocument $document,
        public readonly bool $force = false,
        public readonly ?int $maxChars = null,
        public readonly ?int $overlapChars = null,
    ) {
        $this->onQueue((string) config('entity-ai.rag.queue', 'ai'));
    }

    public function handle(IndexingService $indexing): int
    {
        return $indexing->indexDocument($this->document, $this->force, $this->maxChars, $this->overlapChars);
    }

    public function uniqueId(): string
    {
        return 'entity-ai:index:'.$this->document->id;
    }
}
