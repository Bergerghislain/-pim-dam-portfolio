# Product Data Portfolio (Mini-PIM + DAM + Orchestration)

[![CI](https://github.com/Bergerghislain/-pim-dam-portfolio/actions/workflows/ci.yml/badge.svg)](https://github.com/Bergerghislain/-pim-dam-portfolio/actions/workflows/ci.yml)

Portfolio monorepo by **Ghislain THEUBO** focused on product-data platform problems:

- complex product modeling (attributes, locales/scopes, variants)
- enrichment workflows
- event-driven catalog sync
- DAM metadata enrichment (async + retries)
- operator UX for orchestration

> Inspired by PIM/DAM product challenges. This is personal demo code — not employer IP.

## Architecture

```text
mini-pim-web ──REST──▶ mini-pim-api (Symfony)
                          │ outbox events
                          ▼
orchestration-dashboard ─▶ dam-service (FastAPI)
```

More detail: [`ARCHITECTURE.md`](./ARCHITECTURE.md) · interview talking points: [`docs/INTERVIEW.md`](./docs/INTERVIEW.md)

## Repository map

| Path | Role |
|---|---|
| `apps/mini-pim-api` | PHP 8.3 / Symfony 7 API + Doctrine |
| `apps/mini-pim-web` | React / TypeScript / Redux UI |
| `apps/dam-service` | Python FastAPI DAM pipeline |
| `apps/orchestration-dashboard` | Cross-service operator dashboard |
| `.github/workflows/ci.yml` | PHPUnit + pytest + frontend builds |

## Quick start

### Option A — Makefile

```bash
make install
make demo-seed
# terminal 1
make api
# terminal 2
make dam
# terminal 3
make web
# terminal 4
make dash
```

### Option B — manual

```bash
# API
cd apps/mini-pim-api
composer install
php bin/console doctrine:schema:update --force
php bin/console doctrine:fixtures:load --no-interaction
php -S 127.0.0.1:8080 -t public

# DAM
cd apps/dam-service
pip install -r requirements.txt
uvicorn app.main:app --reload --port 8090

# UIs
cd apps/mini-pim-web && npm ci && VITE_PIM_API_URL=http://127.0.0.1:8080 npm run dev
cd apps/orchestration-dashboard && npm ci \
  && VITE_PIM_API_URL=http://127.0.0.1:8080 VITE_DAM_API_URL=http://127.0.0.1:8090 npm run dev
```

### Docker (API + DAM + Postgres)

```bash
docker compose up --build
```

- PIM API: http://localhost:8080/api/health  
- DAM API docs: http://localhost:8090/docs  

## API highlights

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
- OpenAPI UI at `/docs`

## Quality gates

```bash
make test    # Symfony PHPUnit + DAM pytest
make build   # Vite production builds
```

CI runs on every push to `main`.

## Design choices

1. **Outbox pattern** for product events (retryable integrations)
2. **Explicit enrichment jobs** (auditable workflows)
3. **Attribute model** with localizable/scopable flags
4. **Async DAM workers** with attempt counters + structured logs
5. **Mock LLM by default** (set `OPENAI_API_KEY` to enable real tagging)

## Security / scope notes

- Demo APIs are intentionally open (no auth) for local exploration
- No production secrets committed
- Optional OpenAI key stays in environment variables only

## License

MIT — see [`LICENSE`](./LICENSE)
