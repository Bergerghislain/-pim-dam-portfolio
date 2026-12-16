# DAM Metadata Enrichment Service

FastAPI service:

`upload → metadata extraction → AI tagging → searchable catalog`

```bash
pip install -r requirements.txt
uvicorn app.main:app --reload --port 8090
```

- Docs: http://127.0.0.1:8090/docs
- Mock LLM by default
- Set `OPENAI_API_KEY` for real tagging
- Tests: `pytest -q`
