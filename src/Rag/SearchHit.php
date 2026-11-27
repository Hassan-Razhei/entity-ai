<?php

declare(strict_types=1);

namespace EntityAi\Rag;

final readonly class SearchHit
{
    public function __construct(
        public DocumentChunk $chunk,
        public float $score,
        public ?string $source = null,
    ) {}
}
