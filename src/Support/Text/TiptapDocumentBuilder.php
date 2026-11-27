<?php

declare(strict_types=1);

namespace EntityAi\Support\Text;

/**
 * Converts structured block arrays into a Tiptap-compatible document.
 * Block names are output formats, not Entity domain objects.
 */
class TiptapDocumentBuilder
{
    /**
     * @param  array<int, array<string, mixed>>  $blocks
     * @return array<string, mixed>
     */
    public function fromStructuredBlocks(array $blocks): array
    {
        $content = [];

        foreach ($blocks as $block) {
            $type = (string) ($block['type'] ?? 'paragraph');
            $text = trim((string) ($block['text'] ?? ''));

            if ($type === 'heading' && $text !== '') {
                $level = max(1, min((int) ($block['level'] ?? 2), 6));
                $content[] = [
                    'type' => 'heading',
                    'attrs' => ['level' => $level],
                    'content' => [['type' => 'text', 'text' => $text]],
                ];
            } elseif ($type === 'quranicVerse') {
                if ($text !== '') {
                    $content[] = [
                        'type' => 'quranicVerse',
                        'attrs' => [
                            'text' => $text,
                            'surah' => (string) ($block['surah'] ?? ''),
                            'ayah' => (string) ($block['ayah'] ?? ''),
                        ],
                        'content' => [['type' => 'text', 'text' => $text]],
                    ];
                }
            } elseif ($type === 'heritagePoetry') {
                $sadr = trim((string) ($block['sadr'] ?? ''));
                $ajuz = trim((string) ($block['ajuz'] ?? ''));
                $poet = trim((string) ($block['poet'] ?? ''));
                $fallback = $text !== '' ? $text : trim("{$sadr} *** {$ajuz}");

                if ($fallback !== '') {
                    $content[] = [
                        'type' => 'heritagePoetry',
                        'attrs' => [
                            'sadr' => $sadr,
                            'ajuz' => $ajuz,
                            'poet' => $poet,
                            'source' => (string) ($block['source'] ?? ''),
                        ],
                        'content' => [['type' => 'text', 'text' => $fallback]],
                    ];
                }
            } elseif ($type === 'scholarlyFootnote' && $text !== '') {
                $content[] = [
                    'type' => 'paragraph',
                    'attrs' => ['footnoteType' => 'scholarly'],
                    'content' => [['type' => 'text', 'text' => $text]],
                ];
            } elseif ($text !== '') {
                $content[] = [
                    'type' => 'paragraph',
                    'content' => [['type' => 'text', 'text' => $text]],
                ];
            }
        }

        return ['type' => 'doc', 'content' => $content];
    }
}
