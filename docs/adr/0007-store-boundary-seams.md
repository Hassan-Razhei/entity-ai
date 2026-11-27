# ADR 0007: Store boundary seams for legacy host schemas

Status: accepted.

## Context

`IndexingService` originally queried the configured chunks table directly to
check `document_id` + `content_hash`. That silently assumed a host schema with a
`document_id` column. EntityPostgre's existing table uses `content_node_id` and
a foreign key, so the check could not be translated by table-name config alone.
`HybridSearchService` also had no way to pass a caller-supplied similarity
threshold, and its result rows omitted chunk metadata needed by host tools.

## Decision

1. `ChunkStore` gains `documentHashExists(string $documentId, string $hash): bool`.
   `IndexingService` delegates the duplicate check to the injected store; each
   host adapter maps the identifiers to its own columns.
2. `HybridSearchService::search()` accepts an optional `?float $minSimilarity`
   and forwards it as `filters['min_similarity']`. Store adapters may honour it;
   the configured threshold remains the default.
3. Each fused result now includes a `metadata` key from the stored chunk so host
   adapters can reconstruct domain-specific payloads (e.g. `node_slug`) without
   requerying the store.

## Consequences

- The package never writes host column names in `src/`.
- Existing stores must implement the new method; the bundled
  `DatabaseChunkStore` and test fake do so.
- Adding metadata to search results is additive and does not change existing
  keys.
