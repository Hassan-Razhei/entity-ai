# ADR 0005: Audit events by default, host persistence by adapter

- Status: Accepted
- Date: 2026-11-28

## Context

The reference `AiAuditService` wrote directly to `App\Models\Activity` with Entity-specific descriptions and morph IDs. The package cannot assume that table, model or permission vocabulary.

## Decision

`AiAuditRecorder` emits `AiToolExecuted`, `AiApprovalDecided` and `AiEntityMutated` framework events by default. EntityPostgre listens to those events and writes `Activity` rows with its existing descriptions. Hosts may bind a recorder that writes elsewhere.

## Consequences

- Package code has no persistence assumptions for audit.
- Existing Entity audit history stays intact and searchable.
- Hosts that forget to register listeners still get events but no persisted audit trail; the install guide calls this out.
