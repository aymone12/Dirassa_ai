import httpx
from fastapi import HTTPException, status

from app.settings import Settings


class GoogleAiClient:
    def __init__(self, settings: Settings) -> None:
        self.settings = settings

    async def generate(self, prompt: str, model: str | None = None) -> str:
        if not self.settings.google_ai_api_key:
            raise HTTPException(status_code=status.HTTP_503_SERVICE_UNAVAILABLE, detail="GOOGLE_AI_API_KEY is missing.")

        model_name = model or self.settings.google_ai_model
        url = f"{self.settings.google_ai_base_url.rstrip('/')}/models/{model_name}:generateContent"

        async with httpx.AsyncClient(timeout=45) as client:
            response = await client.post(
                url,
                params={"key": self.settings.google_ai_api_key},
                json={"contents": [{"parts": [{"text": prompt}]}]},
            )

        if response.status_code >= 400:
            raise HTTPException(status_code=status.HTTP_502_BAD_GATEWAY, detail="Google AI request failed.")

        return str(response.json().get("candidates", [{}])[0].get("content", {}).get("parts", [{}])[0].get("text", ""))
