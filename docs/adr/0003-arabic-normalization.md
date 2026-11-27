# ADR 0003: Dual-track Arabic normalization

- Status: Accepted
- Date: 2026-11-28

## Context

Arabic full-text matching benefits from stripping diacritics, tatweel, alef variants and Persian/Arabic digit differences. Doing that to the text sent to an LLM or embedding provider loses orthography and can change meaning.

## Decision

`ArabicTextNormalizer` exposes two methods:

- `cleanForDisplayOrEmbedding()` removes invisible characters, normalizes newlines/spaces and preserves all letters and diacritics.
- `normalizeForSearch()` additionally strips diacritics/tatweel and folds alef/ya/ta-marbuta/hamza and digit variants.

Only `normalized_content` and the lexical query are built from the search-normalized text. Chunk `content`, embeddings and LLM prompts use the cleaned original.

## Consequences

- Lexical recall improves without corrupting generated answers or vector representations.
- Any host adapter that writes chunks directly must follow the same two-column convention.
- Search normalization is idempotent and safe to re-run on reindex.
