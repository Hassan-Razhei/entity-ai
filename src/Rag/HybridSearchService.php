<?php

declare(strict_types=1);

namespace EntityAi\Rag;

use EntityAi\Contracts\AuthorizesAi;
use EntityAi\Contracts\ChunkStore;
use EntityAi\Contracts\EmbeddingProvider;
use EntityAi\Contracts\ResolvesAiEntity;
use EntityAi\Support\Text\ArabicTextNormalizer;

/**
 * Vector + lexical retrieval with reciprocal rank fusion. No host model or
 * query builder is touched; visibility is delegated to AuthorizesAi.
 */
class HybridSearchService
{
    public function __construct(
        protected ChunkStore $store,
        protected EmbeddingProvider $embeddings,
        protected AuthorizesAi $authorizer,
        protected ResolvesAiEntity $entities,
        protected ArabicTextNormalizer $normalizer,
    ) {}

    /**
     * @return list<array<string, mixed>>
     */
    public function search(
        string $query,
        ?object $actor = null,
        ?object $scopeEntity = null,
        int $limit = 6,
        ?float $minSimilarity = null,
    ): array {
        $limit = max(1, min($limit, (int) config('entity-ai.rag.max_results', 20)));
        $cleanQuery = $this->normalizer->cleanForDisplayOrEmbedding($query);

        if ($cleanQuery === '' || ! $this->authorizer->canChat($actor)) {
            return [];
        }

        if ($scopeEntity !== null && ! $this->authorizer->canViewEntity($actor, $scopeEntity)) {
            return [];
        }

        $filters = [];
        if ($scopeEntity !== null) {
            $filters = [
                'entity_type' => $this->entities->type($scopeEntity),
                'entity_id' => $this->entities->identifier($scopeEntity),
            ];
        }

        if ($minSimilarity !== null) {
            // Store adapters read this optional filter; the package default
            // remains the configured threshold.
            $filters['min_similarity'] = $minSimilarity;
        }

        $candidateLimit = $limit * (int) config('entity-ai.rag.candidate_multiplier', 3);

        $vector = $this->embeddings->embed([$cleanQuery])[0] ?? [];
        $vectorHits = $this->store->searchByVector($vector, $candidateLimit, $filters);
        $lexicalHits = $this->store->searchLexical($query, $candidateLimit, $filters);

        $rrfK = max(1, (int) config('entity-ai.rag.rrf_k', 60));
        $merged = [];

        foreach ($vectorHits as $rank => $hit) {
            $merged[$hit->chunk->id] = [
                'chunk' => $hit->chunk,
                'score' => 1.0 / ($rrfK + $rank + 1),
                'matched_by' => ['vector'],
            ];
        }

        foreach ($lexicalHits as $rank => $hit) {
            $rrf = 1.0 / ($rrfK + $rank + 1);
            if (isset($merged[$hit->chunk->id])) {
                $merged[$hit->chunk->id]['score'] += $rrf;
                $merged[$hit->chunk->id]['matched_by'][] = 'lexical';
            } else {
                $merged[$hit->chunk->id] = [
                    'chunk' => $hit->chunk,
                    'score' => $rrf,
                    'matched_by' => ['lexical'],
                ];
            }
        }

        usort($merged, fn ($a, $b) => $b['score'] <=> $a['score']);

        return array_map(
            fn (array $entry): array => [
                'chunk_id' => $entry['chunk']->id,
                'document_id' => $entry['chunk']->documentId,
                'entity_type' => $entry['chunk']->entityType,
                'entity_id' => $entry['chunk']->entityId,
                'title' => $entry['chunk']->title,
                'hierarchy_path' => $entry['chunk']->metadata['hierarchy_path'] ?? null,
                'matched_by' => array_values(array_unique($entry['matched_by'])),
                'score' => round($entry['score'], 6),
                'excerpt' => $entry['chunk']->content,
                'metadata' => $entry['chunk']->metadata,
            ],
            array_slice($merged, 0, $limit),
        );
    }
}
