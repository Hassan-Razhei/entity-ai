<?php

declare(strict_types=1);

use EntityAi\Support\Text\DocumentImportExtractor;
use EntityAi\Support\Text\TiptapDocumentBuilder;

it('builds a tiptap document from generic blocks', function () {
    $document = (new TiptapDocumentBuilder)->fromStructuredBlocks([
        ['type' => 'heading', 'level' => 2, 'text' => 'Introduction'],
        ['type' => 'paragraph', 'text' => 'Hello world'],
        ['type' => 'paragraph', 'text' => ''],
    ]);

    expect($document['type'])->toBe('doc')
        ->and($document['content'])->toHaveCount(2)
        ->and($document['content'][0]['attrs']['level'])->toBe(2)
        ->and($document['content'][1]['content'][0]['text'])->toBe('Hello world');
});

it('extracts plain text and html without requiring phpword', function () {
    $extractor = new DocumentImportExtractor;
    $path = sys_get_temp_dir().'/entity-ai-'.uniqid().'.html';
    file_put_contents($path, "<p>Hello <strong>world</strong></p><p>مرحبا</p>");

    try {
        expect($extractor->extractFromPath($path))->toContain('Hello world')->toContain('مرحبا');
    } finally {
        @unlink($path);
    }
});

it('delegates pdf extraction to the host', function () {
    $path = sys_get_temp_dir().'/entity-ai-'.uniqid().'.pdf';
    file_put_contents($path, 'not a pdf');

    try {
        (new DocumentImportExtractor)->extractFromPath($path);
    } catch (RuntimeException $exception) {
        expect($exception->getMessage())->toContain('host-provided OCR');
        return;
    } finally {
        @unlink($path);
    }

    $this->fail('Expected a RuntimeException for PDF extraction.');
});
