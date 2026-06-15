from functools import lru_cache
from pathlib import Path

from dotenv import load_dotenv
from pydantic import Field
from pydantic_settings import BaseSettings, SettingsConfigDict


ROOT_DIR = Path(__file__).resolve().parents[2]
LARAVEL_ENV = ROOT_DIR / ".env"
load_dotenv(LARAVEL_ENV)


class Settings(BaseSettings):
    app_name: str = "Dirassa AI NLP Service"
    bluesmind_api_key: str = Field(default="", alias="BLUESMIND_API_KEY")
    bluesmind_base_url: str = Field(default="https://api.bluesmind.com/v1", alias="BLUESMIND_BASE_URL")
    bluesmind_model: str = Field(default="gpt-4o", alias="BLUESMIND_MODEL")
    bluesmind_fallback_model: str = Field(default="gpt-5", alias="BLUESMIND_FALLBACK_MODEL")
    google_ai_api_key: str = Field(default="", alias="GOOGLE_AI_API_KEY")
    google_ai_base_url: str = Field(default="https://generativelanguage.googleapis.com/v1beta", alias="GOOGLE_AI_BASE_URL")
    google_ai_model: str = Field(default="gemini-1.5-flash", alias="GOOGLE_AI_MODEL")
    youtube_api_key: str = Field(default="", alias="YOUTUBE_API_KEY")
    youtube_base_url: str = Field(default="https://www.googleapis.com/youtube/v3", alias="YOUTUBE_BASE_URL")

    model_config = SettingsConfigDict(extra="ignore", populate_by_name=True)


@lru_cache
def get_settings() -> Settings:
    return Settings()
