# Contributing / local workflow

## Prerequisites

- PHP 8.3 + Composer
- Node 22+
- Python 3.12+

## Day-to-day

```bash
make install
make demo-seed
make test
make build
```

## Conventions

- Keep APIs boring and explicit (clear status codes, validation errors)
- Prefer services over fat controllers for write paths
- Add/adjust tests with behavior changes
- No secrets in git; use env vars (`OPENAI_API_KEY`, DB URL, webhook URL)
