from __future__ import annotations

import asyncio
import logging
import os
from pathlib import Path
from typing import Any, Protocol

import httpx

logger = logging.getLogger("dam-service.llm")


class Tagger(Protocol):
    async def tag(self, filename: str, metadata: dict[str, Any]) -> list[str]: ...


class MockLLM:
    """Deterministic tagger used when OPENAI_API_KEY is absent."""

    async def tag(self, filename: str, metadata: dict[str, Any]) -> list[str]:
        await asyncio.sleep(0.01)
        stem = Path(filename).stem.lower().replace("_", "-")
        tags = {"asset", "auto-tagged"}
        for token in stem.split("-"):
            if len(token) > 2:
                tags.add(token)
        if str(metadata.get("content_type", "")).startswith("image/"):
            tags.update({"image", "visual", "dam"})
        if "product" in stem:
            tags.add("product-shot")
        return sorted(tags)


class OpenAILLM:
    async def tag(self, filename: str, metadata: dict[str, Any]) -> list[str]:
        try:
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
            logger.warning("LLM call failed, falling back to mock tags: %s", exc)
            return await MockLLM().tag(filename, metadata)


def build_tagger() -> Tagger:
    return OpenAILLM() if os.getenv("OPENAI_API_KEY") else MockLLM()
