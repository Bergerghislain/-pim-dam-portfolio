# PIM / DAM Portfolio

Portfolio monorepo aligned with product-data platform challenges (PIM modeling, enrichment workflows, DAM metadata, event-driven sync, orchestration UI).

Built by **Ghislain THEUBO** as demonstrable side projects (not employer code).

## What's inside

| App | Stack | What it shows |
|---|---|---|
| `apps/mini-pim-api` | PHP 8.3 / Symfony 7 / Doctrine | Product model, attributes, variants, bulk enrichment, outbox events + webhook dispatch |
| `apps/mini-pim-web` | React / TypeScript / Redux | Product browsing + bulk enrichment UI |
| `apps/dam-service` | Python / FastAPI | Upload → metadata extraction → AI auto-tagging (mock LLM by default) → searchable catalog, retries, webhook receiver |
| `apps/orchestration-dashboard` | React / TypeScript / Redux | Cross-API dashboard to visualize products/jobs/events and trigger workflows |

## Quick start (local, no Docker)

### 1) Mini-PIM API

```bash
cd apps/mini-pim-api
composer install
# default DATABASE_URL is SQLite in .env
php bin/console doctrine:schema:update --force
php bin/console doctrine:fixtures:load --no-interaction
php -S 127.0.0.1:8080 -t public
```

### 2) DAM service

```bash
cd apps/dam-service
python3 -m venv .venv && source .venv/bin/activate
pip install -r requirements.txt
uvicorn app.main:app --reload --port 8090
```

Optional: set `OPENAI_API_KEY` for real LLM tagging (otherwise deterministic mock tags).

### 3) Frontends

```bash
cd apps/mini-pim-web
npm install
VITE_PIM_API_URL=http://127.0.0.1:8080 npm run dev
```

```bash
cd apps/orchestration-dashboard
npm install
VITE_PIM_API_URL=http://127.0.0.1:8080 VITE_DAM_API_URL=http://127.0.0.1:8090 npm run dev
```

## Docker Compose

```bash
docker compose up --build
```

- PIM API: http://localhost:8080/api/health  
- DAM API: http://localhost:8090/health  

Frontends still run via Vite locally (lighter DX).

## Key API endpoints

### Mini-PIM
- `GET/POST /api/products`
- `GET/PUT/DELETE /api/products/{id}`
- `GET/POST /api/attributes`
- `POST /api/enrichment/bulk`
- `GET /api/enrichment/jobs`
- `GET /api/events`
- `POST /api/events/dispatch`

### DAM
- `POST /assets/upload`
- `GET /assets/{id}`
- `GET /catalog/search?q=`
- `POST /webhooks/catalog`

## Domain mapping (interview talking points)

- **Product modeling**: SKU, family, localized/scopable attributes, variant axes  
- **Enrichment workflows**: bulk job updates multiple products and emits events  
- **Event-driven integration**: outbox table + webhook dispatch to external catalog/DAM  
- **DAM AI enrichment**: async queue, retries, observability logs, searchable tags  
- **Orchestration UX**: single dashboard to trigger and observe jobs across services  

## Notes

- This is a **portfolio MVP**, intentionally bounded but production-shaped.  
- No secrets committed. LLM calls are optional.  
- Employer projects (Dassault, Gustave Roussy, etc.) are **not** included here.
