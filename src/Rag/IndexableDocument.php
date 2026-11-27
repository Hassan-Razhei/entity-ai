<?php

declare(strict_types=1);

namespace EntityAi\Rag;

/**
 * Domain-agnostic unit of content handed to the indexing pipeline.
 */
final readonly class IndexableDocument
{
    /**
     * @param  array<string, mixed>  $metadata
     */
    public function __construct(
        public string $id,
        public string $content,
        public ?string $title = null,
        public ?string $entityType = null,
        public ?string $entityId = null,
        public array $metadata = [],
        public ?string $language = null,
        public ?string $sourceUrl = null,
    ) {}

    public function fingerprint(): string
    {
        return hash('sha256', implode('|', [
            $this->id,
            $this->title ?? '',
            $this->content,
            json_encode($this->metadata, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        ]));
    }
}
