from fastapi import APIRouter, Depends

from app.clients.bluesmind import BluesMindClient
from app.clients.google_ai import GoogleAiClient
from app.clients.youtube import YouTubeClient
from app.schemas.nlp import (
    ExamAnalysisRequest,
    ExamAnalysisResponse,
    HomeworkHelpRequest,
    HomeworkHelpResponse,
    RecommendationRequest,
    RecommendationResponse,
    YouTubeSearchRequest,
    YouTubeSearchResponse,
)
from app.settings import Settings, get_settings

router = APIRouter(prefix="/api/nlp", tags=["AI/NLP"])


def moroccan_tutor_system(level: str) -> str:
    return (
        "Tu es un tuteur expert pour les élèves marocains. "
        f"Niveau: {level}. Réponds en français clair, étape par étape, "
        "avec des exemples adaptés au programme marocain."
    )


async def generate_with_provider(settings: Settings, provider: str, prompt: str, system: str, model: str | None = None) -> str:
    if provider == "google":
        return await GoogleAiClient(settings).generate(f"{system}\n\n{prompt}", model=model)

    return await BluesMindClient(settings).chat(prompt=prompt, system=system, model=model)


@router.post("/homework-help", response_model=HomeworkHelpResponse)
async def homework_help(payload: HomeworkHelpRequest, settings: Settings = Depends(get_settings)) -> HomeworkHelpResponse:
    answer = await generate_with_provider(
        settings=settings,
        provider=payload.provider,
        model=payload.model,
        system=moroccan_tutor_system(payload.level),
        prompt=f"Matière: {payload.subject}\nQuestion: {payload.question}",
    )

    return HomeworkHelpResponse(answer=answer, provider=payload.provider)


@router.post("/exam-analysis", response_model=ExamAnalysisResponse)
async def exam_analysis(payload: ExamAnalysisRequest, settings: Settings = Depends(get_settings)) -> ExamAnalysisResponse:
    prompt = (
        f"Analyse cet examen de {payload.subject} pour le niveau {payload.level}. "
        "Retourne: thèmes principaux, difficulté, compétences testées, pièges fréquents, "
        "plan de révision priorisé.\n\n"
        f"Examen:\n{payload.exam_text}"
    )
    analysis = await generate_with_provider(
        settings=settings,
        provider=payload.provider,
        system=moroccan_tutor_system(payload.level),
        prompt=prompt,
    )

    return ExamAnalysisResponse(analysis=analysis, provider=payload.provider)


@router.post("/recommendations", response_model=RecommendationResponse)
async def recommendations(payload: RecommendationRequest, settings: Settings = Depends(get_settings)) -> RecommendationResponse:
    weak_subjects = ", ".join(payload.weak_subjects) or "aucune matière faible déclarée"
    prompt = (
        "Crée des recommandations personnalisées pour un élève marocain. "
        f"Niveau: {payload.level}. Matières faibles: {weak_subjects}. "
        f"Scores récents: {payload.recent_scores}. Temps disponible: {payload.available_minutes_per_day} minutes/jour. "
        "Retourne un plan concret sur 7 jours avec cours, exercices et révisions."
    )
    result = await generate_with_provider(
        settings=settings,
        provider=payload.provider,
        system=moroccan_tutor_system(payload.level),
        prompt=prompt,
    )

    return RecommendationResponse(recommendations=result, provider=payload.provider)


@router.post("/youtube-lessons", response_model=YouTubeSearchResponse)
async def youtube_lessons(payload: YouTubeSearchRequest, settings: Settings = Depends(get_settings)) -> YouTubeSearchResponse:
    parts = [payload.query, payload.subject or "", payload.level or "", "cours maroc bac explication"]
    query = " ".join(part for part in parts if part).strip()
    videos = await YouTubeClient(settings).search_lessons(query=query, max_results=payload.max_results)

    return YouTubeSearchResponse(videos=videos)
