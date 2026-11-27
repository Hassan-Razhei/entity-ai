# ADR 0001: Contract boundaries instead of shared application models

- Status: Accepted
- Date: 2026-11-28

## Context

The reference implementation imported `App\Models\User`, `Book`, `Manuscript`, `Audio`, `Video`, `ContentNode`, `AiUsageLog` and `Activity`, plus `App\Enums\UserRole`, Entity policies and morph maps. Copying those files into a package would make `hassan-razhei/entity-ai` unusable outside EntityPostgre and would create circular namespace coupling.

## Decision

The package defines eleven injectable contracts (`AuthorizesAi`, `ResolvesAiEntity`, `ProvidesIndexableContent`, `ChunkStore`, `EmbeddingProvider`, `ConversationStore`, `AiAuditRecorder`, `AiUsageRecorder`, `AgentRegistry`, `ToolRegistry`, `StreamResponder`). Every host-specific value crosses one of these boundaries. Defaults are deliberately minimal (`AllowAllAuthorizer`, `NullContentProvider`, `GenericEntityResolver`) and production hosts must override them.

## Consequences

- `src/` contains no `App\*` references, Entity Gates, role enums or hardcoded entity types.
- EntityPostgre keeps its existing behavior in adapters and can evolve independently.
- A fresh installation needs a short binding section in a service provider; this is documented as an install step.
- More wiring is required than a monolithic copy, but the package can be reused and tested in isolation.
