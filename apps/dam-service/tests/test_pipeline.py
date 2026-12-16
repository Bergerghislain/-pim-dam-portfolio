import asyncio

from fastapi.testclient import TestClient

from app.llm import MockLLM
from app.main import app

client = TestClient(app)


def test_upload_enrich_and_search():
    files = {"file": ("product-blue-jacket.png", b"fake-bytes", "image/png")}
    upload = client.post("/assets/upload", files=files)
    assert upload.status_code == 200
    body = upload.json()
    asset_id = body["id"]
    assert body["status"] == "completed"
    assert "product-shot" in body["tags"]
    assert "image" in body["tags"]
    assert body["metadata"]["extension"] == "png"

    detail = client.get(f"/assets/{asset_id}").json()
    assert detail["status"] == "completed"

    search = client.get("/catalog/search", params={"q": "jacket"}).json()
    assert search["total"] >= 1
    assert any(item["id"] == asset_id for item in search["items"])


def test_webhook_ingestion():
    payload = {"type": "product.updated", "payload": {"sku": "ABC"}}
    response = client.post("/webhooks/catalog", json=payload)
    assert response.status_code == 200
    assert response.json()["accepted"] is True
    events = client.get("/webhooks/events").json()
    assert events["total"] >= 1


def test_mock_llm_tags():
    tags = asyncio.run(MockLLM().tag("product-red-sneaker.jpg", {"content_type": "image/jpeg"}))
    assert "product-shot" in tags
    assert "sneaker" in tags
