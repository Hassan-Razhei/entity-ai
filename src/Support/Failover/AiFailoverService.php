<?php

declare(strict_types=1);

namespace EntityAi\Support\Failover;

use EntityAi\Events\AiProviderDegraded;
use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Contracts\Events\Dispatcher;

class AiFailoverService
{
    public function __construct(
        protected Cache $cache,
        protected Dispatcher $events,
    ) {}

    /**
     * Resolve an ordered provider => model chain using only configured
     * providers, moving temporarily degraded ones to the end.
     *
     * @return array<string, string|null>|string
     */
    public function resolveTextProviders(): array|string
    {
        $defaultProvider = (string) config('ai.default', 'openai');

        if (! (bool) config('entity-ai.failover.enabled', true)) {
            return $defaultProvider;
        }

        /** @var array<string, string|null> $chain */
        $chain = (array) config('entity-ai.failover.text_chain', []);
        $names = array_values(array_unique([$defaultProvider, ...array_keys($chain)]));

        $healthy = [];
        $degraded = [];

        foreach ($names as $provider) {
            if (! $this->isProviderConfigured($provider)) {
                continue;
            }

            $model = $chain[$provider] ?? null;

            if ($this->isDegraded($provider)) {
                $degraded[$provider] = $model;
            } else {
                $healthy[$provider] = $model;
            }
        }

        $ordered = $healthy + $degraded;

        return $ordered === [] ? $defaultProvider : $ordered;
    }

    /**
     * Embeddings stay pinned to one provider/vector space: switching would
     * corrupt a pgvector HNSW index.
     */
    public function embeddingsProvider(): string
    {
        return (string) config('ai.default_for_embeddings', config('ai.default', 'openai'));
    }

    public function markDegraded(string $provider, string $reason = ''): void
    {
        $ttl = max(10, (int) config('entity-ai.failover.cooldown_seconds', 60));
        $store = $this->cacheStore();

        $store->put($this->key($provider), [
            'degraded' => true,
            'reason' => $reason,
            'marked_at' => now()->toISOString(),
        ], now()->addSeconds($ttl));

        $this->events->dispatch(new AiProviderDegraded($provider, $reason));
    }

    public function clearDegraded(string $provider): void
    {
        $this->cacheStore()->forget($this->key($provider));
    }

    public function isDegraded(string $provider): bool
    {
        return $this->cacheStore()->has($this->key($provider));
    }

    /** @return array<int, array<string, mixed>> */
    public function getProviderHealth(): array
    {
        /** @var array<string, string|null> $chain */
        $chain = (array) config('entity-ai.failover.text_chain', []);
        $default = (string) config('ai.default', 'openai');
        $names = array_values(array_unique([$default, ...array_keys($chain)]));

        $status = [];
        foreach ($names as $name) {
            $degradedInfo = $this->cacheStore()->get($this->key($name));
            $status[] = [
                'provider' => $name,
                'is_default' => $name === $default,
                'configured' => $this->isProviderConfigured($name),
                'healthy' => $degradedInfo === null,
                'degraded_info' => is_array($degradedInfo) ? $degradedInfo : null,
            ];
        }

        return $status;
    }

    protected function isProviderConfigured(string $provider): bool
    {
        $cfg = config("ai.providers.{$provider}") ?? config("entity-ai.providers.{$provider}");

        if (! is_array($cfg)) {
            return false;
        }

        if ($provider === 'ollama') {
            return filled($cfg['url'] ?? null);
        }

        return filled($cfg['key'] ?? null);
    }

    protected function key(string $provider): string
    {
        return (string) config('entity-ai.failover.cache_prefix', 'entity-ai:provider_degraded:').$provider;
    }

    protected function cacheStore(): Cache
    {
        $store = config('entity-ai.failover.cache_store');

        return $store ? $this->cache->store($store) : $this->cache;
    }
}
