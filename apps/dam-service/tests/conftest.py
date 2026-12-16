import os

import pytest

# Make enrichment deterministic and synchronous under pytest.
os.environ["DAM_SYNC_PROCESSING"] = "1"
os.environ.pop("OPENAI_API_KEY", None)


@pytest.fixture(autouse=True)
def _reset_state():
    from fastapi.testclient import TestClient

    from app.main import app

    with TestClient(app) as client:
        client.delete("/demo/reset")
    yield
