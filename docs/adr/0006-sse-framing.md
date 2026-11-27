# ADR 0006: Preserve the SSE frame protocol, genericize the payload source

- Status: Accepted
- Date: 2026-11-28

## Context

The Entity frontend depends on a precise SSE contract: SDK events are JSON in `data:` frames, then a custom `conversation_meta` frame, then `[DONE]`. Changing framing would break the deployed Vue client and nginx streaming config.

## Decision

`DefaultStreamResponder` keeps the exact framing and headers from `2f40a1d`. `StreamResponder` is injectable for hosts needing a different protocol. The JS client keeps the same event names, accepts generic `entity_identifier`/`context_key` fields, and retains `entity_slug`/`node_slug` aliases.

## Consequences

- Existing clients continue to work after the package link.
- New hosts can opt out of `conversation_meta` or `[DONE]` through config.
- Clients must still treat `stream_end` as the authoritative completion signal; `[DONE]` is only a sentinel.
