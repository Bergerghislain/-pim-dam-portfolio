"""DAM Metadata Enrichment Workflow.

Upload → metadata extraction → AI auto-tagging (mockable LLM) → searchable catalog.
Event-driven via an in-memory queue with retries + structured logs.
"""

from __future__ import annotations

import asyncio
import logging
import mimetypes
import os
import uuid
from datetime import datetime, timezone
from enum import Enum
from pathlib import Path
from typing import Any

import aiofiles
from fastapi import FastAPI, File, HTTPException, UploadFile
from fastapi.middleware.cors import CORSMiddleware
from pydantic import BaseModel, Field

logging.basicConfig(
    level=logging.INFO,
    format="%(asctime)s %(levelname)s %(name)s %(message)s",
)
logger = logging.getLogger("dam-service")

STORAGE_DIR = Path(os.getenv("DAM_STORAGE_DIR", "/tmp/dam-storage"))
STORAGE_DIR.mkdir(parents=True, exist_ok=True)
MAX_RETRIES = int(os.getenv("DAM_MAX_RETRIES", "3"))
USE_REAL_LLM = bool(os.getenv("OPENAI_API_KEY"))

app = FastAPI(title="DAM Metadata Enrichment", version="1.0.0")
app.add_middleware(
    CORSMiddleware,
    allow_origins=["*"],
    allow_methods=["*"],
    allow_headers=["*"],
)


class JobStatus(str, Enum):
    queued = "queued"
    processing = "processing"
    completed = "completed"
    failed = "failed"


class Asset(BaseModel):
    id: str
    filename: str
    content_type: str
    size_bytes: int
    storage_path: str
    created_at: str
    metadata: dict[str, Any] = Field(default_factory=dict)
    tags: list[str] = Field(default_factory=list)
    status: JobStatus = JobStatus.queued
    attempts: int = 0
    last_error: str | None = None


class CatalogSearchResponse(BaseModel):
    total: int
    items: list[Asset]


# In-memory catalog + queue (demo-friendly; swap for Redis/SQS in production)
CATALOG: dict[str, Asset] = {}
QUEUE: asyncio.Queue[str] = asyncio.Queue()
WEBHOOK_EVENTS: list[dict[str, Any]] = []


class MockLLM:
    """Deterministic tagger used when OPENAI_API_KEY is absent."""

    async def tag(self, filename: str, metadata: dict[str, Any]) -> list[str]:
        await asyncio.sleep(0.05)
        stem = Path(filename).stem.lower().replace("_", "-")
        tags = {"asset", "auto-tagged"}
        for token in stem.split("-"):
            if len(token) > 2:
                tags.add(token)
        if metadata.get("content_type", "").startswith("image/"):
            tags.update({"image", "visual", "dam"})
        if "product" in stem:
            tags.add("product-shot")
        return sorted(tags)


class OpenAILLM:
    async def tag(self, filename: str, metadata: dict[str, Any]) -> list[str]:
        # Optional real call; falls back to mock on any error.
        try:
            import httpx

            prompt = (
                "Return 5 short lowercase tags for a DAM asset named "
                f"'{filename}' with metadata {metadata}. "
                "Reply as comma-separated values only."
            )
            async with httpx.AsyncClient(timeout=20) as client:
                response = await client.post(
                    "https://api.openai.com/v1/chat/completions",
                    headers={"Authorization": f"Bearer {os.environ['OPENAI_API_KEY']}"},
                    json={
                        "model": "gpt-4o-mini",
                        "messages": [{"role": "user", "content": prompt}],
                        "temperature": 0.2,
                    },
                )
                response.raise_for_status()
                content = response.json()["choices"][0]["message"]["content"]
                return [t.strip().lower() for t in content.split(",") if t.strip()][:8]
        except Exception as exc:  # noqa: BLE001
            logger.warning("LLM call failed, using mock tags: %s", exc)
            return await MockLLM().tag(filename, metadata)


llm = OpenAILLM() if USE_REAL_LLM else MockLLM()


def extract_metadata(filename: str, content_type: str, size: int) -> dict[str, Any]:
    extension = Path(filename).suffix.lower().lstrip(".")
    return {
        "filename": filename,
        "content_type": content_type,
        "extension": extension,
        "size_bytes": size,
        "extracted_at": datetime.now(timezone.utc).isoformat(),
        "extractor": "local-basic-v1",
    }


async def process_asset(asset_id: str) -> None:
    asset = CATALOG[asset_id]
    asset.status = JobStatus.processing
    asset.attempts += 1
    logger.info("processing asset=%s attempt=%s", asset_id, asset.attempts)
    try:
        metadata = extract_metadata(asset.filename, asset.content_type, asset.size_bytes)
        tags = await llm.tag(asset.filename, metadata)
        asset.metadata = metadata
        asset.tags = tags
        asset.status = JobStatus.completed
        asset.last_error = None
        logger.info("completed asset=%s tags=%s", asset_id, tags)
    except Exception as exc:  # noqa: BLE001
        asset.last_error = str(exc)
        if asset.attempts < MAX_RETRIES:
            asset.status = JobStatus.queued
            await QUEUE.put(asset_id)
            logger.warning("retry scheduled asset=%s error=%s", asset_id, exc)
        else:
            asset.status = JobStatus.failed
            logger.error("failed asset=%s error=%s", asset_id, exc)


async def worker(name: str) -> None:
    logger.info("worker-%s started", name)
    while True:
        asset_id = await QUEUE.get()
        try:
            await process_asset(asset_id)
        finally:
            QUEUE.task_done()


@app.on_event("startup")
async def startup() -> None:
    for i in range(2):
        asyncio.create_task(worker(str(i + 1)))
    logger.info("DAM service ready storage=%s llm=%s", STORAGE_DIR, type(llm).__name__)


@app.get("/health")
async def health() -> dict[str, Any]:
    return {
        "status": "ok",
        "service": "dam-enrichment",
        "queue_size": QUEUE.qsize(),
        "assets": len(CATALOG),
        "llm": type(llm).__name__,
    }


@app.post("/assets/upload", response_model=Asset)
async def upload_asset(file: UploadFile = File(...)) -> Asset:
    asset_id = str(uuid.uuid4())
    filename = file.filename or f"asset-{asset_id}"
    content_type = file.content_type or mimetypes.guess_type(filename)[0] or "application/octet-stream"
    dest = STORAGE_DIR / f"{asset_id}_{filename}"

    size = 0
    async with aiofiles.open(dest, "wb") as out:
        while chunk := await file.read(1024 * 1024):
            size += len(chunk)
            await out.write(chunk)

    asset = Asset(
        id=asset_id,
        filename=filename,
        content_type=content_type,
        size_bytes=size,
        storage_path=str(dest),
        created_at=datetime.now(timezone.utc).isoformat(),
        status=JobStatus.queued,
    )
    CATALOG[asset_id] = asset
    await QUEUE.put(asset_id)
    logger.info("enqueued asset=%s file=%s size=%s", asset_id, filename, size)
    return asset


@app.get("/assets/{asset_id}", response_model=Asset)
async def get_asset(asset_id: str) -> Asset:
    asset = CATALOG.get(asset_id)
    if not asset:
        raise HTTPException(status_code=404, detail="Asset not found")
    return asset


@app.get("/catalog/search", response_model=CatalogSearchResponse)
async def search_catalog(q: str = "") -> CatalogSearchResponse:
    query = q.strip().lower()
    items = list(CATALOG.values())
    if query:
        items = [
            a
            for a in items
            if query in a.filename.lower()
            or any(query in tag for tag in a.tags)
            or query in str(a.metadata).lower()
        ]
    items.sort(key=lambda a: a.created_at, reverse=True)
    return CatalogSearchResponse(total=len(items), items=items)


@app.post("/webhooks/catalog")
async def catalog_webhook(payload: dict[str, Any]) -> dict[str, Any]:
    """Receives Mini-PIM outbox events (product.created/updated/enriched)."""
    event = {
        "received_at": datetime.now(timezone.utc).isoformat(),
        "payload": payload,
    }
    WEBHOOK_EVENTS.append(event)
    logger.info("webhook received type=%s", payload.get("type"))
    return {"accepted": True}


@app.get("/webhooks/events")
async def list_webhook_events() -> dict[str, Any]:
    return {"total": len(WEBHOOK_EVENTS), "items": WEBHOOK_EVENTS[-50:]}
