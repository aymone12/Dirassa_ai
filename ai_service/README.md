# Dirassa AI FastAPI NLP Service

Backend-only Python service for AI/NLP features:

- Homework help
- Exam analysis
- Personalized recommendations
- YouTube Data API v3 lesson search

## Setup

Add real keys to the local Laravel `.env` file only:

```env
BLUESMIND_API_KEY=
BLUESMIND_BASE_URL=https://api.bluesmind.com/v1
BLUESMIND_MODEL=gpt-4o
BLUESMIND_FALLBACK_MODEL=gpt-5

GOOGLE_AI_API_KEY=
GOOGLE_AI_BASE_URL=https://generativelanguage.googleapis.com/v1beta
GOOGLE_AI_MODEL=gemini-1.5-flash

YOUTUBE_API_KEY=
YOUTUBE_BASE_URL=https://www.googleapis.com/youtube/v3
```

Install and run:

```bash
cd ai_service
python -m venv .venv
.venv\Scripts\activate
pip install -r requirements.txt
uvicorn app.main:app --reload --port 8001
```

## Endpoints

- `GET /health`
- `POST /api/nlp/homework-help`
- `POST /api/nlp/exam-analysis`
- `POST /api/nlp/recommendations`
- `POST /api/nlp/youtube-lessons`

Example YouTube request:

```json
{
  "query": "limites fonctions",
  "subject": "Math",
  "level": "2eme_annee_bac",
  "max_results": 5
}
```
