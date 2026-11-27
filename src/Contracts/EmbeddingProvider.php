<?php

declare(strict_types=1);

namespace EntityAi\Contracts;

interface EmbeddingProvider
{
    /**
     * @param  list<string>  $texts
     * @return list<list<float>>
     */
    public function embed(array $texts): array;

    public function dimensions(): int;

    public function name(): string;
}
