<?php

declare(strict_types=1);

namespace EntityAi\Tests\Support\Fakes;

use EntityAi\Contracts\ChunkStore;
use EntityAi\Rag\DocumentChunk;
use EntityAi\Rag\SearchHit;

class FakeChunkStore implements ChunkStore
{
    /** @var array<string, DocumentChunk> */
    public array $rows = [];

    public int $deletes = 0;

    public function upsertMany(iterable $chunks): int
    {
        $count = 0;
        foreach ($chunks as $chunk) {
            $this->rows[$chunk->id] = $chunk;
            $count++;
        }

        return $count;
    }

    public function deleteDocument(string $documentId): void
    {
        foreach ($this->rows as $id => $chunk) {
            if ($chunk->documentId === $documentId) {
                unset($this->rows[$id]);
            }
        }

        $this->deletes++;
    }

    public function deleteEntity(string $entityType, string $entityId): void
    {
        foreach ($this->rows as $id => $chunk) {
            if ($chunk->entityType === $entityType && $chunk->entityId === $entityId) {
                unset($this->rows[$id]);
            }
        }
    }

    public function find(string $id): ?DocumentChunk
    {
        return $this->rows[$id] ?? null;
    }

    public function documentHashExists(string $documentId, string $hash): bool
    {
        foreach ($this->rows as $chunk) {
            if ($chunk->documentId === $documentId && ($chunk->metadata['document_hash'] ?? null) === $hash) {
                return true;
            }
        }

        return false;
    }

    public function searchByVector(array $embedding, int $limit = 10, array $filters = []): array
    {
        $hits = [];
        foreach ($this->matches($filters) as $chunk) {
            if ($chunk->embedding === []) {
                continue;
            }

            $dot = array_sum(array_map(fn ($a, $b) => $a * $b, $embedding, $chunk->embedding));
            if ($dot > 0) {
                $hits[] = new SearchHit($chunk, (float) $dot, 'vector');
            }
        }

        usort($hits, fn ($a, $b) => $b->score <=> $a->score);

        return array_slice($hits, 0, $limit);
    }

    public function searchLexical(string $query, int $limit = 10, array $filters = []): array
    {
        $hits = [];
        $needle = mb_strtolower(trim($query), 'UTF-8');

        foreach ($this->matches($filters) as $chunk) {
            if ($needle !== '' && str_contains(mb_strtolower($chunk->content, 'UTF-8'), $needle)) {
                $hits[] = new SearchHit($chunk, 1.0, 'lexical');
            }
        }

        return array_slice($hits, 0, $limit);
    }

    /** @return list<DocumentChunk> */
    private function matches(array $filters): array
    {
        return array_values(array_filter(
            $this->rows,
            fn (DocumentChunk $chunk): bool => (! isset($filters['entity_type']) || $chunk->entityType === $filters['entity_type'])
                && (! isset($filters['entity_id']) || $chunk->entityId === $filters['entity_id'])
                && (! isset($filters['document_id']) || $chunk->documentId === $filters['document_id']),
        ));
    }
}
