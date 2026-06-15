import httpx
from fastapi import HTTPException, status

from app.settings import Settings


class YouTubeClient:
    def __init__(self, settings: Settings) -> None:
        self.settings = settings

    async def search_lessons(self, query: str, max_results: int = 5) -> list[dict[str, str]]:
        if not self.settings.youtube_api_key:
            raise HTTPException(status_code=status.HTTP_503_SERVICE_UNAVAILABLE, detail="YOUTUBE_API_KEY is missing.")

        async with httpx.AsyncClient(timeout=20) as client:
            response = await client.get(
                f"{self.settings.youtube_base_url.rstrip('/')}/search",
                params={
                    "key": self.settings.youtube_api_key,
                    "part": "snippet",
                    "q": query,
                    "type": "video",
                    "safeSearch": "strict",
                    "maxResults": max(1, min(max_results, 10)),
                    "relevanceLanguage": "fr",
                    "regionCode": "MA",
                },
            )

        if response.status_code >= 400:
            raise HTTPException(status_code=status.HTTP_502_BAD_GATEWAY, detail="YouTube Data API request failed.")

        videos = []
        for item in response.json().get("items", []):
            video_id = item.get("id", {}).get("videoId", "")
            snippet = item.get("snippet", {})
            videos.append(
                {
                    "video_id": video_id,
                    "title": snippet.get("title", ""),
                    "channel": snippet.get("channelTitle", ""),
                    "thumbnail_url": snippet.get("thumbnails", {}).get("medium", {}).get("url", ""),
                    "url": f"https://www.youtube.com/watch?v={video_id}",
                }
            )

        return videos
