# Orchestration Dashboard

Operator UI that consumes Mini-PIM + DAM APIs.

```bash
npm ci
VITE_PIM_API_URL=http://127.0.0.1:8080 \
VITE_DAM_API_URL=http://127.0.0.1:8090 \
npm run dev
```

Features:

- product / enrichment job / outbox overview
- trigger enrichment
- dispatch outbox events to DAM webhook
- DAM health + catalog snapshot
