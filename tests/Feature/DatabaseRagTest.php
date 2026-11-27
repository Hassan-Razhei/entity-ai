<?php

declare(strict_types=1);

use EntityAi\Rag\DatabaseChunkStore;
use Illuminate\Support\Facades\DB;

it('stores and searches chunks with the portable sqlite fallback', function () {
    DB::table((string) config('entity-ai.tables.chunks'))->insert([
        'id' => 'chunk-1',
        'document_id' => 'doc-1',
        'title' => 'Test',
        'entity_type' => 'thing',
        'entity_id' => 'thing-1',
        'chunk_index' => 0,
        'content' => 'hello world',
        'normalized_content' => 'hello world',
        'embedding' => json_encode([0.0, 0.0, 1.0]),
        'content_hash' => str_repeat('a', 64),
        'metadata' => json_encode(['source' => 'test']),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $store = new DatabaseChunkStore;

    $vector = $store->searchByVector([0.0, 0.0, 1.0], 5, ['document_id' => 'doc-1']);
    $lexical = $store->searchLexical('hello', 5, ['document_id' => 'doc-1']);

    expect($vector)->toHaveCount(1)
        ->and($vector[0]->score)->toBeGreaterThan(0.99)
        ->and($vector[0]->chunk->metadata['source'])->toBe('test')
        ->and($lexical)->toHaveCount(1)
        ->and($lexical[0]->source)->toBe('lexical');
});
