# Architecture

## Runtime topology

```text
┌──────────────────────┐     REST      ┌────────────────────────────┐
│  mini-pim-web        │──────────────▶│  mini-pim-api (Symfony)    │
│  React/TS/Redux      │               │  Products / Attributes /   │
└──────────────────────┘               │  Enrichment / Outbox       │
                                       └─────────────┬──────────────┘
                                                     │ webhook dispatch
┌──────────────────────┐     REST      ┌─────────────▼──────────────┐
│ orchestration-dash   │──────────────▶│  dam-service (FastAPI)     │
│ React/TS/Redux       │               │  upload → enrich → search  │
└──────────────────────┘               └────────────────────────────┘
```

## Mini-PIM domain model

- `AttributeDefinition`: catalog attribute metadata (`text|number|boolean|select`, localizable, scopable)
- `Product`: SKU, family, status
- `ProductValue`: value row with optional `locale` + `scope`
- `ProductVariant`: variant SKU + axes JSON (`color`, `size`, …)
- `EnrichmentJob`: bulk enrichment execution record
- `OutboxEvent`: integration event with status/attempts

### Write path

1. API mutates product aggregate
2. Outbox event is persisted in the same unit of work
3. `/api/events/dispatch` pushes pending events to DAM webhook
4. Failed deliveries remain retryable (`pending` → `failed` after max attempts)

## DAM pipeline

1. Upload stored on disk (`DAM_STORAGE_DIR`)
2. Job enqueued in asyncio queue
3. Metadata extraction
4. Tagging via `MockLLM` or `OpenAILLM`
5. Catalog index updated for search
6. Retries with attempt counter + structured logs

## Why this shape

It mirrors product-data platform concerns without overclaiming production scale:

- modeling complexity
- enrichment as a workflow
- event-driven extensibility
- operability (jobs, statuses, logs, CI)
