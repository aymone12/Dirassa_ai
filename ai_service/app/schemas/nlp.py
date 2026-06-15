from pydantic import BaseModel, Field


class HomeworkHelpRequest(BaseModel):
    question: str = Field(min_length=5, max_length=4000)
    subject: str = Field(min_length=2, max_length=100)
    level: str = Field(min_length=2, max_length=50)
    provider: str = "bluesmind"
    model: str | None = None


class HomeworkHelpResponse(BaseModel):
    answer: str
    provider: str


class ExamAnalysisRequest(BaseModel):
    exam_text: str = Field(min_length=20, max_length=12000)
    subject: str = Field(min_length=2, max_length=100)
    level: str = Field(min_length=2, max_length=50)
    provider: str = "bluesmind"


class ExamAnalysisResponse(BaseModel):
    analysis: str
    provider: str


class RecommendationRequest(BaseModel):
    level: str = Field(min_length=2, max_length=50)
    weak_subjects: list[str] = Field(default_factory=list, max_length=10)
    recent_scores: dict[str, float] = Field(default_factory=dict)
    available_minutes_per_day: int = Field(default=90, ge=15, le=600)
    provider: str = "bluesmind"


class RecommendationResponse(BaseModel):
    recommendations: str
    provider: str


class YouTubeSearchRequest(BaseModel):
    query: str = Field(min_length=2, max_length=200)
    subject: str | None = Field(default=None, max_length=100)
    level: str | None = Field(default=None, max_length=50)
    max_results: int = Field(default=5, ge=1, le=10)


class YouTubeVideo(BaseModel):
    video_id: str
    title: str
    channel: str
    thumbnail_url: str
    url: str


class YouTubeSearchResponse(BaseModel):
    videos: list[YouTubeVideo]
