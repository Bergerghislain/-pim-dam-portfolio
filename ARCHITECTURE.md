# Architecture

```
[mini-pim-web] ----REST----> [mini-pim-api]
                                 |  outbox events
                                 v
                         [dam-service webhook]
                                 ^
[orchestration-dashboard] -------+----REST----> [dam-service]
```

## Mini-PIM bounded context

- `AttributeDefinition`: catalog attribute metadata (localizable / scopable)
- `Product`: SKU + family + status
- `ProductValue`: attribute values with optional locale/scope
- `ProductVariant`: variant axes (color/size/…)
- `EnrichmentJob`: bulk enrichment run history
- `OutboxEvent`: reliable integration events for external sync

## DAM pipeline

1. Upload asset to local storage
2. Enqueue job
3. Extract basic metadata
4. Auto-tag via MockLLM or OpenAI
5. Index into searchable in-memory catalog
6. Retry with attempt counter on failure

## Why this shape

Mirrors product-data platform concerns: modeling, enrichment, orchestration, event integrations, observability — without claiming employer IP.
