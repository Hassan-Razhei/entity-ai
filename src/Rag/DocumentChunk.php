<?php

declare(strict_types=1);

namespace EntityAi\Rag;

/**
 * A stored chunk plus its optional vector representation.
 */
final readonly class DocumentChunk
{
    /**
     * @param  list<float>  $embedding
     * @param  array<string, mixed>  $metadata
     */
    public function __construct(
        public string $id,
        public string $documentId,
        public string $content,
        public int $position = 0,
        public array $embedding = [],
        public array $metadata = [],
        public ?string $entityType = null,
        public ?string $entityId = null,
        public ?string $title = null,
    ) {}
}
