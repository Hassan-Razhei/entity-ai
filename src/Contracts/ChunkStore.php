<?php

declare(strict_types=1);

namespace EntityAi\Contracts;

use EntityAi\Rag\DocumentChunk;
use EntityAi\Rag\SearchHit;

/**
 * Persistence boundary for RAG chunks. Implementations may be pgvector,
 * Meilisearch, an in-memory test double, etc.
 */
interface ChunkStore
{
    /**
     * @param  iterable<DocumentChunk>  $chunks
     */
    public function upsertMany(iterable $chunks): int;

    public function deleteDocument(string $documentId): void;

    public function deleteEntity(string $entityType, string $entityId): void;

    public function find(string $id): ?DocumentChunk;

    /**
     * Determine whether a document already has chunks with this fingerprint.
     * Store adapters implement this so indexing does not assume a generic
     * document_id column.
     */
    public function documentHashExists(string $documentId, string $hash): bool;

    /**
     * @param  list<float>  $embedding
     * @return list<SearchHit>
     */
    public function searchByVector(array $embedding, int $limit = 10, array $filters = []): array;

    /**
     * @return list<SearchHit>
     */
    public function searchLexical(string $query, int $limit = 10, array $filters = []): array;
}
