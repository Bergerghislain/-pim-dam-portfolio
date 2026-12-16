# Interview notes — how to present this repo

This monorepo is a **portfolio MVP** inspired by product-data platform challenges (PIM/DAM).  
It is **not** employer code.

## 60-second pitch

> I built a mini product-data stack to practice the domain: a Symfony PIM API with attributes, variants and bulk enrichment; an event outbox that syncs to a DAM service; and React/Redux UIs to operate enrichment and observe jobs. The goal was ownership end-to-end: modeling, workflows, integrations, and operability.

## Map to Studios concerns

| Studios theme | Where it lives here |
|---|---|
| Product modeling | `AttributeDefinition`, localized/scopable values, variant axes |
| Enrichment workflows | `POST /api/enrichment/bulk` + `EnrichmentJob` |
| Event-driven integrations | `OutboxEvent` + `/api/events/dispatch` → DAM webhook |
| AI enrichment | DAM async tagging (`MockLLM` / optional OpenAI) |
| Orchestration UX | `apps/orchestration-dashboard` |
| Quality / ownership | PHPUnit + pytest + GitHub Actions CI |

## Design decisions worth defending

1. **Outbox pattern** instead of direct sync in the request path — keeps writes fast and makes retries explicit.
2. **Attribute metadata separate from values** — closer to real PIM modeling than free-form JSON blobs.
3. **Bulk enrichment as a job entity** — auditable workflow, not a silent update.
4. **DAM queue + retries** — demonstrates Built-it/Own-it habits (observability, failure handling).
5. **Mock LLM by default** — demo is reproducible without secrets; real LLM is opt-in.

## Honest boundaries (say this if asked)

- In-memory DAM catalog (fine for demo; Redis/Postgres would be next).
- SQLite by default for API DX; Postgres via Docker Compose.
- Symfony proficiency is growing — this repo is deliberate practice on that stack.
- No auth/RBAC beyond open demo APIs (intentionally scoped).

## Suggested live demo path (5–7 min)

1. `GET /api/products` — seeded catalog  
2. Bulk enrich 2 products from Mini-PIM web  
3. Show `/api/enrichment/jobs` + `/api/events`  
4. Dispatch outbox → DAM `/webhooks/events`  
5. Upload an asset to DAM and search by tag  
