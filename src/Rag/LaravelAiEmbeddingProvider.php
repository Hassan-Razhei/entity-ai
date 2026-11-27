<?php

declare(strict_types=1);

namespace EntityAi\Rag;

use EntityAi\Contracts\EmbeddingProvider;
use Laravel\Ai\Embeddings;

/**
 * Default embedding boundary backed by laravel/ai. The provider is pinned:
 * it is intentionally NOT part of the chat failover chain.
 */
class LaravelAiEmbeddingProvider implements EmbeddingProvider
{
    public function __construct(
        protected ?string $provider = null,
        protected ?string $model = null,
    ) {
        $this->provider ??= (string) config('entity-ai.rag.embedding_provider', config('ai.default_for_embeddings', config('ai.default', 'openai')));
    }

    public function embed(array $texts): array
    {
        if ($texts === []) {
            return [];
        }

        $pending = Embeddings::for($texts)->dimensions($this->dimensions());
        $response = $pending->generate(provider: $this->provider, model: $this->model);

        return array_values($response->embeddings);
    }

    public function dimensions(): int
    {
        return (int) config('entity-ai.rag.dimensions', 1536);
    }

    public function name(): string
    {
        return $this->provider.'/'.($this->model ?? 'default');
    }
}
