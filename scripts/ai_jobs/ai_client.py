from __future__ import annotations

import json
import os
import urllib.error
import urllib.request
from pathlib import Path
from typing import Any


ROOT_DIR = Path(__file__).resolve().parents[2]


def load_env(path: Path | None = None) -> None:
    env_path = path or ROOT_DIR / ".env"
    if not env_path.exists():
        return

    for raw_line in env_path.read_text(encoding="utf-8").splitlines():
        line = raw_line.strip()
        if not line or line.startswith("#") or "=" not in line:
            continue

        key, value = line.split("=", 1)
        os.environ.setdefault(key.strip(), value.strip().strip('"').strip("'"))


def post_json(url: str, payload: dict[str, Any], headers: dict[str, str] | None = None) -> dict[str, Any]:
    data = json.dumps(payload).encode("utf-8")
    request = urllib.request.Request(
        url,
        data=data,
        headers={
            "Accept": "application/json",
            "Content-Type": "application/json",
            **(headers or {}),
        },
        method="POST",
    )

    try:
        with urllib.request.urlopen(request, timeout=45) as response:
            return json.loads(response.read().decode("utf-8"))
    except urllib.error.HTTPError as exc:
        message = exc.read().decode("utf-8", errors="replace")
        raise RuntimeError(f"AI API request failed with HTTP {exc.code}: {message}") from exc


class BluesMindClient:
    def __init__(self) -> None:
        load_env()
        self.api_key = os.environ.get("BLUESMIND_API_KEY", "")
        self.base_url = os.environ.get("BLUESMIND_BASE_URL", "https://api.bluesmind.com/v1").rstrip("/")
        self.model = os.environ.get("BLUESMIND_MODEL", "gpt-4o")

        if not self.api_key:
            raise RuntimeError("Missing BLUESMIND_API_KEY in .env")

    def chat(self, prompt: str, system: str, model: str | None = None) -> str:
        body = post_json(
            f"{self.base_url}/chat/completions",
            {
                "model": model or self.model,
                "messages": [
                    {"role": "system", "content": system},
                    {"role": "user", "content": prompt},
                ],
                "temperature": 0.4,
            },
            {"Authorization": f"Bearer {self.api_key}"},
        )

        return str(body.get("choices", [{}])[0].get("message", {}).get("content", ""))


class GoogleAiClient:
    def __init__(self) -> None:
        load_env()
        self.api_key = os.environ.get("GOOGLE_AI_API_KEY", "")
        self.base_url = os.environ.get("GOOGLE_AI_BASE_URL", "https://generativelanguage.googleapis.com/v1beta").rstrip("/")
        self.model = os.environ.get("GOOGLE_AI_MODEL", "gemini-1.5-flash")

        if not self.api_key:
            raise RuntimeError("Missing GOOGLE_AI_API_KEY in .env")

    def generate(self, prompt: str, model: str | None = None) -> str:
        body = post_json(
            f"{self.base_url}/models/{model or self.model}:generateContent?key={self.api_key}",
            {"contents": [{"parts": [{"text": prompt}]}]},
        )

        return str(body.get("candidates", [{}])[0].get("content", {}).get("parts", [{}])[0].get("text", ""))
