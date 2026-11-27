<?php

declare(strict_types=1);

namespace EntityAi\Support\Text;

class ArabicTextChunker
{
    public function __construct(
        protected ?ArabicTextNormalizer $normalizer = null,
    ) {
        $this->normalizer ??= new ArabicTextNormalizer;
    }

    /**
     * Split Arabic/mixed text into overlapping chunks respecting paragraph and
     * sentence boundaries.
     *
     * @return list<array{index: int, content: string, normalized_content: string, char_length: int, estimated_tokens: int}>
     */
    public function chunk(string $text, ?int $maxChars = null, ?int $overlapChars = null): array
    {
        $maxChars = max(200, $maxChars ?? (int) config('entity-ai.rag.chunk_max_chars', 1200));
        $overlapChars = $overlapChars ?? (int) config('entity-ai.rag.chunk_overlap_chars', 180);
        $overlapChars = max(0, min($overlapChars, (int) floor($maxChars / 2)));

        $clean = $this->normalizer->cleanForDisplayOrEmbedding($text);
        if ($clean === '') {
            return [];
        }

        $units = $this->splitIntoUnits($clean, $maxChars);
        $chunks = [];
        $current = '';

        foreach ($units as $unit) {
            $candidate = $current === '' ? $unit : "{$current}\n\n{$unit}";

            if (mb_strlen($candidate, 'UTF-8') <= $maxChars) {
                $current = $candidate;
                continue;
            }

            if ($current !== '') {
                $chunks[] = $this->formatChunk(count($chunks), $current);
                $overlap = $this->tailOverlap($current, $overlapChars);
                $current = $overlap !== '' ? "{$overlap}\n\n{$unit}" : $unit;

                if (mb_strlen($current, 'UTF-8') > $maxChars) {
                    $current = $unit;
                }
            } else {
                $chunks[] = $this->formatChunk(count($chunks), $unit);
                $current = '';
            }
        }

        if ($current !== '') {
            $chunks[] = $this->formatChunk(count($chunks), $current);
        }

        return $chunks;
    }

    /** @return list<string> */
    protected function splitIntoUnits(string $text, int $maxChars): array
    {
        $paragraphs = preg_split("/\n{2,}/", $text) ?: [$text];
        $units = [];

        foreach ($paragraphs as $paragraph) {
            $paragraph = trim($paragraph);
            if ($paragraph === '') {
                continue;
            }

            if (mb_strlen($paragraph, 'UTF-8') <= $maxChars) {
                $units[] = $paragraph;
                continue;
            }

            $sentences = preg_split('/(?<=[\.\!\؟\؛\n])\s+/u', $paragraph) ?: [$paragraph];
            $buffer = '';

            foreach ($sentences as $sentence) {
                $sentence = trim($sentence);
                if ($sentence === '') {
                    continue;
                }

                if (mb_strlen($sentence, 'UTF-8') > $maxChars) {
                    if ($buffer !== '') {
                        $units[] = $buffer;
                        $buffer = '';
                    }

                    foreach ($this->splitByWords($sentence, $maxChars) as $part) {
                        $units[] = $part;
                    }

                    continue;
                }

                $candidate = $buffer === '' ? $sentence : "{$buffer} {$sentence}";
                if (mb_strlen($candidate, 'UTF-8') <= $maxChars) {
                    $buffer = $candidate;
                } else {
                    if ($buffer !== '') {
                        $units[] = $buffer;
                    }

                    $buffer = $sentence;
                }
            }

            if ($buffer !== '') {
                $units[] = $buffer;
            }
        }

        return $units;
    }

    /** @return list<string> */
    protected function splitByWords(string $text, int $maxChars): array
    {
        $words = preg_split('/\s+/u', $text) ?: [$text];
        $parts = [];
        $line = '';

        foreach ($words as $word) {
            $candidate = $line === '' ? $word : "{$line} {$word}";
            if (mb_strlen($candidate, 'UTF-8') <= $maxChars) {
                $line = $candidate;
            } else {
                if ($line !== '') {
                    $parts[] = $line;
                }

                $line = mb_strlen($word, 'UTF-8') > $maxChars
                    ? mb_substr($word, 0, $maxChars, 'UTF-8')
                    : $word;
            }
        }

        if ($line !== '') {
            $parts[] = $line;
        }

        return $parts;
    }

    protected function tailOverlap(string $text, int $overlapChars): string
    {
        if ($overlapChars <= 0) {
            return '';
        }

        $len = mb_strlen($text, 'UTF-8');
        if ($len <= $overlapChars) {
            return $text;
        }

        $tail = mb_substr($text, $len - $overlapChars, $overlapChars, 'UTF-8');

        if (preg_match('/^\S+\s+(.*)$/us', $tail, $matches)) {
            return trim($matches[1]);
        }

        return trim($tail);
    }

    /** @return array{index: int, content: string, normalized_content: string, char_length: int, estimated_tokens: int} */
    protected function formatChunk(int $index, string $content): array
    {
        return [
            'index' => $index,
            'content' => $content,
            'normalized_content' => $this->normalizer->normalizeForSearch($content),
            'char_length' => mb_strlen($content, 'UTF-8'),
            'estimated_tokens' => (int) ceil(mb_strlen($content, 'UTF-8') / 2.5),
        ];
    }
}
