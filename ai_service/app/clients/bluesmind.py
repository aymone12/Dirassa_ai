import httpx
from fastapi import HTTPException, status

from app.settings import Settings


class BluesMindClient:
    def __init__(self, settings: Settings) -> None:
        self.settings = settings

    async def chat(self, prompt: str, system: str, model: str | None = None) -> str:
        if not self.settings.bluesmind_api_key:
            raise HTTPException(status_code=status.HTTP_503_SERVICE_UNAVAILABLE, detail="BLUESMIND_API_KEY is missing.")

        async with httpx.AsyncClient(timeout=45) as client:
            response = await client.post(
                f"{self.settings.bluesmind_base_url.rstrip('/')}/chat/completions",
                headers={
                    "Accept": "application/json",
                    "Authorization": f"Bearer {self.settings.bluesmind_api_key}",
                    "Content-Type": "application/json",
                },
                json={
                    "model": model or self.settings.bluesmind_model,
                    "messages": [
                        {"role": "system", "content": system},
                        {"role": "user", "content": prompt},
                    ],
                    "temperature": 0.4,
                },
            )

        if response.status_code >= 400:
            raise HTTPException(status_code=status.HTTP_502_BAD_GATEWAY, detail="BluesMind request failed.")

        return str(response.json().get("choices", [{}])[0].get("message", {}).get("content", ""))
