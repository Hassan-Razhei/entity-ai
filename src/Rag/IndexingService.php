<?php

declare(strict_types=1);

namespace EntityAi\Rag;

use EntityAi\Contracts\ChunkStore;
use EntityAi\Contracts\EmbeddingProvider;
use EntityAi\Contracts\ProvidesIndexableContent;
use EntityAi\Support\Text\ArabicTextChunker;
use Illuminate\Support\Str;
use RuntimeException;

class IndexingService
{
    public function __construct(
        protected ChunkStore $store,
        protected EmbeddingProvider $embeddings,
        protected ProvidesIndexableContent $content,
        protected ArabicTextChunker $chunker,
    ) {}

    public function dimensions(): int
    {
        return $this->embeddings->dimensions();
    }

    /**
     * Index a host-provided document. The normalizer is used only for the
     * lexical index column; the original text is stored for the LLM.
     */
    public function indexDocument(
        IndexableDocument $document,
        bool $force = false,
        ?int $maxChars = null,
        ?int $overlapChars = null,
    ): int {
        $hash = $document->fingerprint();

        if (! $force && $this->alreadyIndexed($document->id, $hash)) {
            return 0;
        }

        $chunks = $this->chunker->chunk($document->content, $maxChars, $overlapChars);
        if ($chunks === []) {
            $this->store->deleteDocument($document->id);

            return 0;
        }

        $hierarchyPath = (string) ($document->metadata['hierarchy_path'] ?? '');
        $inputs = array_map(
            fn (array $chunk): string => $hierarchyPath !== ''
                ? "[{$hierarchyPath}]\n{$chunk['content']}"
                : $chunk['content'],
            $chunks,
        );

        $vectors = $this->embeddings->embed($inputs);
        if (count($vectors) !== count($chunks)) {
            throw new RuntimeException('Embedding count does not match chunk count.');
        }

        $rows = [];
        foreach ($chunks as $i => $chunk) {
            $rows[] = new DocumentChunk(
                id: (string) Str::uuid7(),
                documentId: $document->id,
                content: $chunk['content'],
                position: $chunk['index'],
                embedding: array_values($vectors[$i]),
                metadata: [
                    'normalized_content' => $chunk['normalized_content'],
                    'estimated_tokens' => $chunk['estimated_tokens'],
                    'embedding_model' => $this->embeddings->name(),
                    'document_hash' => $hash,
                    'title' => $document->title,
                    'language' => $document->language,
                    'source_url' => $document->sourceUrl,
                    'hierarchy_path' => $hierarchyPath,
                ] + $document->metadata,
                entityType: $document->entityType,
                entityId: $document->entityId,
                title: $document->title,
            );
        }

        return $this->store->upsertMany($rows);
    }

    /**
     * Index every document exposed by the host's ProvidesIndexableContent.
     */
    public function indexEntity(object $entity, bool $force = false): int
    {
        $total = 0;

        foreach ($this->content->documentsFor($entity) as $document) {
            $total += $this->indexDocument($document, $force);
        }

        return $total;
    }

    public function removeEntity(string $entityType, string $entityId): void
    {
        $this->store->deleteEntity($entityType, $entityId);
    }

    protected function alreadyIndexed(string $documentId, string $hash): bool
    {
        return $this->store->documentHashExists($documentId, $hash);
    }
}
