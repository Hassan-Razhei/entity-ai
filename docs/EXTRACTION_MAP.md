# Extraction map: EntityPostgre `2f40a1d` → `hassan-razhei/entity-ai`

This document is the Phase 0 audit of the reference AI commit. It records what was transferred, what was redesigned behind contracts, and what must remain in the host application as an adapter.

Authoritative reference: `git -C /media/a/hoomm/A/Projects/EntityPostgre show 2f40a1d`.
The full snapshot was extracted to `/tmp/opencode/ref` for reading only.

## 1. Dependency truth

The reference application imported `Laravel\Ai\*` extensively but did **not** declare `laravel/ai` in `composer.json` or `composer.lock`, and its vendor directory had no `laravel/ai`.

`laravel/ai v1.4.2` was inspected as the implementation target:

- requires PHP `^8.3`
- requires Illuminate `^12.0|^13.0`
- provides `Agent`, `Promptable`, `RemembersConversations`, streaming events, approvals and failover events used by the reference code

Therefore this package:

- declares `laravel/ai: ^1.4`
- raises the PHP floor to `^8.3`
- owns its own `config/entity-ai.php`; it does not publish over `config/ai.php`
- keeps optional heavy integrations (`phpoffice/phpword`, PostgreSQL drivers) as `suggest`

The reference application also declared PHP `^8.2`, while its locked `symfony/yaml v8.1.8` requires PHP `>=8.4.1`; that inconsistency is a host concern and is not copied into the package.

## 2. Classification legend

| Mark | Meaning |
| --- | --- |
| G | Generic; transferred with naming/config changes |
| G* | Generic algorithm; domain vocabulary/constants parameterized |
| D | Entity-domain coupled; must stay in EntityPostgre or become an injected adapter |
| H | Host-only integration test/specification; not package code |

## 3. Source-to-package transfer map

| Reference path | Mark | Package counterpart / host action |
| --- | --- | --- |
| `config/ai.php` | G* | Split into package `config/entity-ai.php`. Providers, default models and `ai.default*` stay owned by `laravel/ai`. |
| `app/Services/Ai/AiFailoverService.php` | G | `src/Support/Failover/AiFailoverService.php`; config keys moved from `ai.failover.*` to `entity-ai.failover.*`, cache prefix namespaced. |
| `app/Listeners/LogAiFailoverListener.php` | G | `src/Support/Failover/LogAiFailoverListener.php`; now explicitly registered in the provider (the reference had no registration). |
| `app/Services/Ai/AiCostService.php` | G* | `src/Support/Cost/AiCostService.php` + `DatabaseUsageRecorder` + `UsageRecord`; no `App\Models\User`, role enum or direct `AiUsageLog`. |
| `app/Listeners/RecordAiUsageListener.php` | G* | `src/Support/Audit/RecordAiUsageListener.php`; writes through `AiUsageRecorder`, resolves actors generically, keeps idempotency via `hasRecord()`. |
| `app/Services/Ai/AiAuditService.php` | G* | `src/Contracts/AiAuditRecorder` + `EventAiAuditRecorder`; default emits framework events instead of writing `Activity`. Entity adapter maps events to `Activity`. |
| `app/Services/Ai/Text/ArabicTextNormalizer.php` | G | `src/Support/Text/ArabicTextNormalizer.php`; identical two-track behavior (display-safe vs search-only normalization). |
| `app/Services/Ai/Text/ArabicTextChunker.php` | G | `src/Support/Text/ArabicTextChunker.php`; config-driven 1200/180 defaults. |
| `app/Services/Ai/Text/TiptapDocumentBuilder.php` | G* | `src/Support/Text/TiptapDocumentBuilder.php`; block types remain output formats, not Entity models. |
| `app/Services/Ai/Text/DocumentImportExtractor.php` | G | `src/Support/Text/DocumentImportExtractor.php`; TXT/MD/HTML/DOCX, PDF explicitly delegated to host OCR. |
| `app/Services/Ai/Text/ContentNodeTextExtractor.php` | D | Entity adapter in EntityPostgre: reads `content_json`, `content_html`, `plain_text`, parent hierarchy and morph metadata. |
| `app/Services/Ai/Rag/ArchiveIndexingService.php` | D→G* | Split into `IndexableDocument`, `ProvidesIndexableContent`, `EmbeddingProvider`, `ChunkStore`, `IndexingService`. Host adapter supplies documents and entity IDs. |
| `app/Services/Ai/Rag/HybridRagSearchService.php` | D→G* | `src/Rag/HybridSearchService.php`; vector and lexical legs are in `ChunkStore`, rank fusion (`RRF_K = 60`) is generic, visibility via `AuthorizesAi`. |
| `app/Services/Ai/Evaluation/RagQualityEvaluator.php` | D/H | Algorithm stays in EntityPostgre integration tests with golden `content_node_id` cases. Guard against empty eligible sets. |
| `app/Services/AiAccessService.php` | D | EntityPostgre adapter implementing `AuthorizesAi`; keeps `Gate::forUser`, `canViewRestricted()`, `canAccessStudio()`, `canCurateMetadata()`, `UserRole` budgets. |
| `app/Services/AiConversationService.php` | G* | `src/Conversations/ConversationService.php` + `DatabaseConversationStore` + `ConversationStore`; participant and entity identity via contracts. |
| `app/Ai/Middleware/EnforceAiAccessMiddleware.php` | D→G | `src/Http/Middleware/EnforceAiAccessMiddleware.php`; all checks delegated to `AuthorizesAi`. |
| `app/Ai/Agents/ArchiveResearchAgent.php` | D | Keep in EntityPostgre. Register through `EntityAi::agents()->register()` or `entity-ai.agents.modes`. |
| `app/Ai/Agents/StudioEditorAgent.php` | D | Keep in EntityPostgre; binds `EnforceAiAccessMiddleware` and write tools. |
| `app/Ai/Agents/EntityCatalogingAgent.php` | D | Keep in EntityPostgre. |
| `app/Ai/Agents/HeritageTextStructuringAgent.php` | D* | Keep domain instructions/schema in EntityPostgre; generic block builder lives in the package. |
| `app/Ai/Tools/*` | D | Keep all Entity/archive tools in EntityPostgre. Use `RecordsToolAudits` and `AiAuditRecorder` instead of direct `Activity` writes. |
| `app/Http/Controllers/Api/AiChatController.php` | D→G | `src/Http/Controllers/AiChatController.php`; entity resolution, auth and agent selection injected; validation keys genericized while accepting legacy aliases. |
| `app/Http/Controllers/Api/AiHealthController.php` | G* | `src/Http/Controllers/AiHealthController.php`; table and HNSW index names config-driven. |
| `app/Http/Controllers/Api/AiMetricsController.php` | D→G | `src/Http/Controllers/AiMetricsController.php`; authorization via `AuthorizesAi::canViewMetrics()`. |
| `app/Jobs/Ai/IndexContentNodeJob.php` | D | EntityPostgre job calls `EntityAi::indexer()->indexDocument(...)` or a queued package job. |
| `app/Jobs/Ai/IndexEntityArchiveJob.php` | D | EntityPostgre fan-out job uses its own models/relations. |
| `app/Jobs/Ai/RunEntityCatalogingJob.php` | D | Keep in EntityPostgre. |
| `app/Observers/ContentNodeObserver.php` | D | Keep in EntityPostgre; dispatch package index/delete jobs. |
| `app/Models/ContentChunk.php` | D→G | `src/Models/ContentChunk.php` has no relations; table name is configurable. |
| `app/Models/AiUsageLog.php` | D→G | `src/Models/AiUsageLog.php` has no `user()` relation; actor columns are polymorphic strings. |
| `database/...create_agent_conversations_table.php` | G* | Package migration uses string participant IDs and config-driven names. |
| `database/...ensure_pgvector_extension_exists.php` | G | Package migration guards on `pgsql` and tolerates DB roles that cannot create extensions. |
| `database/...add_entity_context_to_agent_conversations_table.php` | D→G | Package migration adds nullable `entity_type`, `entity_id`, `context_key`; the host maps `context_key` to its own slug column if needed. |
| `database/...create_content_chunks_table.php` | D→G | No FK to `content_nodes`; `document_id` is opaque, `entity_*` are nullable strings, embedding column is `vector` on pgsql and text/JSON on other drivers. |
| `database/...create_ai_usage_logs_table.php` | D→G | No FK to `users`; actor type/id are generic strings. |
| `resources/js/Composables/useAiStream.js` | G* | `resources/js/useAiStream.js`; endpoint and field names configurable, legacy aliases preserved. |
| `resources/js/__tests__/useAiStream.test.js` | G | Protocol fixture; adapt to package field names in host JS tests. |
| `stubs/*.stub` | G | Verbatim laravel/ai stubs; do not publish over host copies. |
| `deploy/nginx-ai-sse.conf`, `deploy/supervisor-ai-worker.conf` | G* | Publishing guide only; paths/queues are host-specific. |
| `tests/Feature/Ai/*.php` | H | Keep in EntityPostgre as integration specs for adapter behavior. |

## 4. Contract boundary map

| Contract | Package default | EntityPostgre adapter responsibility |
| --- | --- | --- |
| `AuthorizesAi` | `AllowAllAuthorizer` (development only) | Map actors to roles, Gates, studio/curation flags, restricted entities and daily budgets. |
| `ResolvesAiEntity` | `GenericEntityResolver` (returns `null`) | Resolve `book|manuscript|audio|video` aliases/FQCNs by slug or ID; expose type/id/title. |
| `ProvidesIndexableContent` | `NullContentProvider` | Convert content nodes into `IndexableDocument` values with hierarchy metadata. |
| `ChunkStore` | `DatabaseChunkStore` | Usually unchanged; override only for another vector backend. |
| `EmbeddingProvider` | `LaravelAiEmbeddingProvider` | Pin to the provider whose vector space matches the existing index. |
| `ConversationStore` | `DatabaseConversationStore` | Override only if host table names/columns differ; `context_key_column` config is usually enough. |
| `AiAuditRecorder` | `EventAiAuditRecorder` | Map package events to `Activity`, notifications, webhooks or version snapshots. |
| `AiUsageRecorder` | `DatabaseUsageRecorder` | Override to write a pre-existing `ai_usage_logs` schema with a `user_id` column. |
| `AgentRegistry` | `AgentRegistry` | Register Entity agents by mode. |
| `ToolRegistry` | `ToolRegistry` | Register Entity tools; package ships no domain tools. |
| `StreamResponder` | `DefaultStreamResponder` | Override only to change SSE framing/headers. |

## 5. Database redesign

| Reference table | Package table (config key) | Change |
| --- | --- | --- |
| `agent_conversations` | `entity-ai.tables.conversations` (`agent_conversations`) | `participant_id` is a nullable string, not a UUID FK; added `context_key`. |
| `agent_conversation_messages` | `entity-ai.tables.messages` (`agent_conversation_messages`) | Unchanged shape; all names config-driven. |
| `content_chunks` | `entity-ai.tables.chunks` (`content_chunks`) | Removed FK to `content_nodes`; `document_id` opaque; `entity_type`/`entity_id` nullable strings; no Entity morph map. |
| `ai_usage_logs` | `entity-ai.tables.usage_logs` (`ai_usage_logs`) | Replaced `user_id` with `actor_type` + `actor_id`; no FK to `users`. |
| `content_nodes`, entity tables, `users`, `activities` | none | Stay in EntityPostgre; package never queries them. |

PostgreSQL uses `vector(dimensions)` and `tsvector`; other drivers use a text JSON embedding and PHP cosine similarity so the package remains testable without pgvector. HNSW/GIN index creation is best-effort and never aborts unrelated migrations.

## 6. Config and environment ownership

`ai.default`, `ai.providers.*`, `ai.default_for_embeddings`, conversation storage in `laravel/ai`, and provider credentials remain **laravel/ai-owned**. The package reads them but never publishes over them.

Package-owned keys are under `entity-ai.*`:

| Key | Env override | Purpose |
| --- | --- | --- |
| `enabled`, `routes.*` | `ENTITY_AI_ENABLED`, `ENTITY_AI_ROUTES_ENABLED`, `ENTITY_AI_ROUTE_PREFIX` | Package switch and opt-in route loading. |
| `contracts.*` | — | Inject host implementations/instances/class strings. |
| `models.*`, `tables.*` | `ENTITY_AI_*_TABLE`, `ENTITY_AI_CONTEXT_KEY_COLUMN` | Model classes and table names. |
| `agents.*`, `tools.*` | `ENTITY_AI_DEFAULT_MODE`, `ENTITY_AI_AGENT_INSTRUCTIONS` | Host registries. |
| `stream.*` | — | Validation limits and SSE frame/header control. |
| `providers`, `failover.*` | `ENTITY_AI_FAILOVER_*` | Chat failover chain/cooldown. |
| `cost.*` | `ENTITY_AI_*LIMIT*`, `ENTITY_AI_DAILY_LIMIT_DEFAULT` | Pricing and budget defaults. |
| `rag.*` | `ENTITY_AI_AUTO_INDEX`, `ENTITY_AI_QUEUE`, `ENTITY_AI_INDEX_DELAY_SECONDS`, `ENTITY_AI_EMBEDDINGS_*` | Chunking, vector search and indexing. |
| `events.*` | `ENTITY_AI_RECORD_USAGE`, `ENTITY_AI_LOG_FAILOVER` | Listener registration. |
| `health.*`, `metrics.*` | `ENTITY_AI_HEALTH_*`, `ENTITY_AI_METRICS_DAYS` | Operational endpoints. |

Reference `.env.example` AI keys are translated in the host link step: `AI_FAILOVER_*` → `ENTITY_AI_FAILOVER_*`, `AI_AUTO_INDEX` → `ENTITY_AI_AUTO_INDEX`, etc. Provider keys such as `GEMINI_API_KEY` stay unchanged.

## 7. HTTP and SSE compatibility

Routes are opt-in (`entity-ai.routes.enabled=true`) or publishable; auth middleware remains host-owned.

| Method | Path | Action |
| --- | --- | --- |
| POST | `{prefix}/stream` | `AiChatController::stream` |
| POST | `{prefix}/approvals/resume` | `AiChatController::resumeApprovals` |
| GET | `{prefix}/conversations` | `AiChatController::conversations` |
| GET | `{prefix}/conversations/{conversationId}/messages` | `AiChatController::messages` |
| GET | `{prefix}/admin/metrics` | `AiMetricsController` |
| GET | `{prefix}/health` | `AiHealthController` |

SSE wire protocol is preserved:

1. `data: {event->toArray()}\n\n` for every SDK stream event
2. `data: {"type":"conversation_meta","conversation_id":"..."}\n\n` when a conversation exists and `stream.include_conversation_meta` is true
3. `data: [DONE]\n\n` when `stream.include_done_frame` is true

Headers: `Cache-Control: no-cache, no-transform`, `Content-Type: text/event-stream; charset=UTF-8`, `X-Accel-Buffering: no`.

The JS client splits on `\n\n`, uses `TextDecoder('utf-8', { stream: true })`, sends the XSRF cookie token, ignores `[DONE]`, and handles `text_delta`, `tool_call`, `tool_result`, `tool_approval_request`, `stream_end`, `conversation_meta` and `error`. Unlike the reference, failed/denied tool results are no longer reported as merely `completed`.

Validation changes: `entity_type` is no longer restricted to four Entity aliases; the resolver decides what is supported. `entity_identifier` is the canonical field and `entity_slug`/`node_slug` remain accepted aliases. `agent_mode` is a free string capped at 50 chars so hosts can add modes.

## 8. Behavioral decisions and known gotchas

1. **Failover is chat-only.** Embeddings remain pinned to one provider/vector space; switching providers would corrupt an existing HNSW index.
2. **Failover moves degraded providers to the end of the chain; it does not remove them.** Minimum cooldown is 10 seconds. Invalid API keys/schema errors are not swallowed by `laravel/ai`.
3. **Approval-resume turns do not fail over** in `laravel/ai v1.4.2`; the SDK slices the provider chain to one provider.
4. **The middleware checks authorization on the first step only.** Write tools must re-check permissions in the host adapter.
5. **Stream callbacks run only after the stream is drained.** If a client aborts early, usage recording and entity-context attachment may not happen.
6. **`conversation_meta` is appended by this package, not by the SDK.** `[DONE]` is a client sentinel; consumers should rely on `stream_end`/`conversation_meta`.
7. **Arabic normalization is dual-track.** Diacritics/tatweel/alef variants are stripped only in `normalized_content`; original text is kept for display and embeddings.
8. **`AI_EMBEDDINGS_DIMENSIONS` must match the vector column.** The package centralizes it as `entity-ai.rag.dimensions`; changing it after indexing requires a reindex.
9. **The reference listeners were not registered.** The package registers them explicitly and makes them configurable.
10. **Reference provider defaults conflicted** (`config/ai.php` said `openai`, `.env.example` said `gemini`). The package never picks a provider for the host; it reads `ai.default*` and documents the choice.
11. **PDF import is not implemented.** Host applications supply OCR/PDF extraction.
12. **Deployment paths/queues are host-specific.** Nginx should disable buffering/gzip for stream routes; supervisor should run the configured `entity-ai.rag.queue`.

## 9. Version recommendation

Target **`v1.0.0`** for the first tagged release after the package test suite and EntityPostgre adapter tests are green. The contract surface and SSE protocol are stable enough to be a 1.0 API; later additions should be additive. Do not tag from the package-first skeleton before integration verification.
