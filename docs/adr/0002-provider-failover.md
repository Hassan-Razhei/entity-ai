# ADR 0002: Chat-only failover with pinned embeddings

- Status: Accepted
- Date: 2026-11-28

## Context

The reference `AiFailoverService` built an ordered provider chain for text models and kept a separate `embeddingsProvider()` helper. In practice the RAG services relied on the laravel/ai default embeddings provider. Failover on embeddings is unsafe because each provider has its own vector space and dimensions; an HNSW index built with one provider cannot accept another provider's vectors.

## Decision

`AiFailoverService::resolveTextProviders()` returns an ordered chain of configured chat providers, moving temporarily degraded providers to the end. `embeddingsProvider()` returns the pinned provider and is never used as a chain. Degradation is recorded in a namespaced cache key with a minimum 10-second cooldown. Only laravel/ai failoverable exceptions (rate limits/5xx/timeouts) trigger a switch; invalid credentials and schema errors surface immediately.

## Consequences

- RAG indexes remain internally consistent.
- A provider outage affects chat before it affects embeddings; operators must configure `ai.default_for_embeddings` deliberately.
- Provider health is observable through `/health` and `/admin/metrics`.
- Approval-resume turns do not fail over because laravel/ai v1.4.2 limits them to the first provider. This is documented for hosts.
