# ADR 0008: Legacy request flags stay behaviourally identical

Status: accepted.

## Context

The host AI stream endpoint historically accepted a `studio_mode` boolean in
addition to `agent_mode`. Passing `studio_mode=true` always selected the studio
agent. A naive package mapping treated `studio_mode` as only a permission flag,
so requests without `agent_mode` fell through to `default_mode` (`research`).
Tests that faked `StudioEditorAgent` then reached the real provider.

The reference usage listener also derived the actor from
`RemembersConversations::conversationParticipant()`, which covers direct
`prompt()` calls made outside an HTTP request. The package listener originally
only checked the streamed response user and the auth manager, so those direct
calls produced usage rows with no actor.

## Decision

1. `entity-ai.agents.studio_mode` names the mode selected by the `studio_mode`
   flag (default `studio`). The chat controller resolves this mode before
   falling back to `agent_mode`/`default_mode`, and marks the request as studio
   work. Approval resume honours the same config key.
2. `RecordAiUsageListener` resolves the actor in this order: streamed response
   conversation user, the agent's generic `conversationParticipant()`, the auth
   manager's user. All three are framework-level contracts; no host model is
   referenced.

## Consequences

- Host payloads and route names remain unchanged; no caller migration needed.
- Hosts with a differently named studio mode only set one config value.
- Direct agent prompts now carry an actor into usage logs, preserving budget
  accounting for non-HTTP invocations.
