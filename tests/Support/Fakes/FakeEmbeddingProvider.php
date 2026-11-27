<?php

declare(strict_types=1);

namespace EntityAi\Tests\Support\Fakes;

use EntityAi\Contracts\EmbeddingProvider;

class FakeEmbeddingProvider implements EmbeddingProvider
{
    /** @var list<string> */
    public array $embedded = [];

    public function __construct(
        private readonly int $dimensions = 3,
        private readonly string $name = 'fake/embed-1',
    ) {}

    public function embed(array $texts): array
    {
        $vectors = [];

        foreach ($texts as $text) {
            $this->embedded[] = $text;
            $vector = array_fill(0, $this->dimensions, 0.0);
            $letter = mb_strtolower(mb_substr(trim($text), 0, 1, 'UTF-8'), 'UTF-8');
            $ord = $letter === '' ? 0 : ord($letter);
            $vector[$ord % $this->dimensions] = 1.0;

            $vectors[] = $vector;
        }

        return $vectors;
    }

    public function dimensions(): int
    {
        return $this->dimensions;
    }

    public function name(): string
    {
        return $this->name;
    }
}
