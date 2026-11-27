<?php

declare(strict_types=1);

use EntityAi\Rag\DocumentChunk;
use EntityAi\Rag\HybridSearchService;
use EntityAi\Rag\IndexableDocument;
use EntityAi\Rag\IndexingService;
use EntityAi\Support\Text\ArabicTextChunker;
use EntityAi\Support\Text\ArabicTextNormalizer;
use EntityAi\Tests\Support\Fakes\FakeAuthorizer;
use EntityAi\Tests\Support\Fakes\FakeChunkStore;
use EntityAi\Tests\Support\Fakes\FakeContentProvider;
use EntityAi\Tests\Support\Fakes\FakeEmbeddingProvider;
use EntityAi\Tests\Support\Fakes\FakeEntityResolver;

it('indexes documents through injected content and embedding boundaries', function () {
    $store = new FakeChunkStore;
    $embeddings = new FakeEmbeddingProvider;
    $content = new FakeContentProvider;
    $content->documents[] = new IndexableDocument(
        id: 'doc-1',
        content: str_repeat('محتوى عربي للاختبار. ', 120),
        title: 'Test document',
        entityType: 'thing',
        entityId: 'thing-1',
    );

    $count = (new IndexingService(
        $store,
        $embeddings,
        $content,
        new ArabicTextChunker,
    ))->indexDocument($content->documents[0]);

    expect($count)->toBeGreaterThan(0)
        ->and($store->rows)->not->toBeEmpty();

    $first = array_values($store->rows)[0];
    expect($first->documentId)->toBe('doc-1')
        ->and($first->metadata['normalized_content'])->not->toBeEmpty()
        ->and($first->metadata['embedding_model'])->toBe('fake/embed-1');
});

it('fuses vector and lexical matches with reciprocal rank fusion', function () {
    $store = new FakeChunkStore;
    $store->rows['chunk-1'] = new DocumentChunk(
        id: 'chunk-1',
        documentId: 'doc-1',
        content: 'hello world',
        embedding: [0.0, 0.0, 1.0],
    );

    $results = (new HybridSearchService(
        $store,
        new FakeEmbeddingProvider,
        new FakeAuthorizer,
        new FakeEntityResolver,
        new ArabicTextNormalizer,
    ))->search('hello', limit: 2);

    expect($results)->toHaveCount(1)
        ->and($results[0]['chunk_id'])->toBe('chunk-1')
        ->and($results[0]['matched_by'])->toContain('vector')
        ->and($results[0]['matched_by'])->toContain('lexical')
        ->and($results[0]['score'])->toBeGreaterThan(0);
});

it('removes entity chunks through the store contract', function () {
    $store = new FakeChunkStore;
    $store->rows['chunk-1'] = new DocumentChunk(
        id: 'chunk-1',
        documentId: 'doc-1',
        content: 'hello',
        entityType: 'thing',
        entityId: 'thing-1',
    );

    (new IndexingService(
        $store,
        new FakeEmbeddingProvider,
        new FakeContentProvider,
        new ArabicTextChunker,
    ))->removeEntity('thing', 'thing-1');

    expect($store->rows)->toBeEmpty();
});
