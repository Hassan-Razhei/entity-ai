# ADR 0004: Own `entity-ai.php`, never publish over `config/ai.php`

- Status: Accepted
- Date: 2026-11-28

## Context

The reference application copied laravel/ai's provider config into `config/ai.php` and appended failover, budget, pricing and RAG keys. Publishing that file from a package would overwrite host provider credentials and diverge from future laravel/ai releases.

## Decision

The package publishes only `config/entity-ai.php`. Provider defaults, provider credentials, `ai.default`, `ai.default_for_embeddings` and laravel/ai conversation storage remain owned by laravel/ai or the host application. The package reads those values but never writes them. All package-specific switches use `ENTITY_AI_*` env names and `entity-ai.*` config keys.

## Consequences

- Upgrading laravel/ai cannot clash with package config.
- Hosts migrating from the reference must translate `AI_FAILOVER_*`/`AI_AUTO_INDEX` env names but keep provider keys unchanged.
- Two config files must be reviewed during upgrades, but ownership is unambiguous.
