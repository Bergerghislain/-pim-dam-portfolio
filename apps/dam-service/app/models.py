from __future__ import annotations

from enum import Enum
from typing import Any

from pydantic import BaseModel, Field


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
