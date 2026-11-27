<?php

declare(strict_types=1);

use EntityAi\Support\Text\ArabicTextChunker;
use EntityAi\Support\Text\ArabicTextNormalizer;

it('preserves diacritics for display and strips them only for search', function () {
    $normalizer = new ArabicTextNormalizer;
    $input = "الْكِتَابُ\x{200B} الأَصْلِيُّ\tلا يُغيَّر ١٢٣";

    $display = $normalizer->cleanForDisplayOrEmbedding($input);
    $search = $normalizer->normalizeForSearch($input);

    expect($display)->toContain('الْكِتَابُ')
        ->and($display)->not->toContain("\u{200B}")
        ->and($display)->toContain('١٢٣')
        ->and($search)->toContain('الكتاب')
        ->and($search)->not->toContain('١٢٣')
        ->and($search)->toContain('123');
});

it('chunks text with overlap and normalized metadata', function () {
    $chunker = new ArabicTextChunker;
    $text = implode("\n\n", array_map(
        fn (int $i): string => "فقرة رقم {$i} ".str_repeat('كلمة ', 80),
        range(1, 4),
    ));

    $chunks = $chunker->chunk($text, 300, 40);

    expect($chunks)->not->toBeEmpty()
        ->and(count($chunks))->toBeGreaterThan(1);

    foreach ($chunks as $chunk) {
        expect($chunk['char_length'])->toBeLessThanOrEqual(300)
            ->and($chunk['normalized_content'])->not->toBeEmpty()
            ->and($chunk['estimated_tokens'])->toBeGreaterThan(0);
    }
});
