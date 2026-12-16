"""DAM Metadata Enrichment Workflow.

Upload → metadata extraction → AI auto-tagging → searchable catalog.
Event-driven via an in-memory queue with retries + structured logs.
"""

from __future__ import annotations

import asyncio
import logging
import mimetypes
import os
import uuid
from contextlib import asynccontextmanager
from datetime import datetime, timezone
from pathlib import Path
from typing import Any

import aiofiles
from fastapi import FastAPI, File, HTTPException, UploadFile
from fastapi.middleware.cors import CORSMiddleware

from app.llm import Tagger, build_tagger
from app.models import Asset, CatalogSearchResponse, JobStatus

logging.basicConfig(
    level=logging.INFO,
    format="%(asctime)s %(levelname)s %(name)s %(message)s",
)
logger = logging.getLogger("dam-service")

STORAGE_DIR = Path(os.getenv("DAM_STORAGE_DIR", "/tmp/dam-storage"))
STORAGE_DIR.mkdir(parents=True, exist_ok=True)
MAX_RETRIES = int(os.getenv("DAM_MAX_RETRIES", "3"))

CATALOG: dict[str, Asset] = {}
QUEUE: asyncio.Queue[str] = asyncio.Queue()
WEBHOOK_EVENTS: list[dict[str, Any]] = []
llm: Tagger = build_tagger()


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


@asynccontextmanager
async def lifespan(_: FastAPI):
    global llm
    llm = build_tagger()
    workers = [asyncio.create_task(worker(str(i + 1))) for i in range(2)]
    logger.info("DAM service ready storage=%s llm=%s", STORAGE_DIR, type(llm).__name__)
    try:
        yield
    finally:
        for task in workers:
            task.cancel()


app = FastAPI(
    title="DAM Metadata Enrichment",
    version="1.1.0",
    description="Portfolio DAM pipeline: upload, enrich, search, webhook ingestion.",
    lifespan=lifespan,
)
app.add_middleware(
    CORSMiddleware,
    allow_origins=["*"],
    allow_methods=["*"],
    allow_headers=["*"],
)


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
    if os.getenv("DAM_SYNC_PROCESSING") == "1":
        # Deterministic path for tests / local debugging.
        await process_asset(asset_id)
    else:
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


@app.delete("/demo/reset")
async def reset_demo_state() -> dict[str, Any]:
    """Test/demo helper to clear in-memory state."""
    CATALOG.clear()
    WEBHOOK_EVENTS.clear()
    while not QUEUE.empty():
        try:
            QUEUE.get_nowait()
            QUEUE.task_done()
        except Exception:  # noqa: BLE001
            break
    return {"reset": True}
