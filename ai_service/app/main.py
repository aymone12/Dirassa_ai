from fastapi import FastAPI
from fastapi.middleware.cors import CORSMiddleware

from app.routers.nlp import router as nlp_router


app = FastAPI(title="Dirassa AI NLP Service", version="0.1.0")

app.add_middleware(
    CORSMiddleware,
    allow_credentials=True,
    allow_headers=["*"],
    allow_methods=["*"],
    allow_origins=["http://localhost", "http://localhost:8000", "http://127.0.0.1:8000"],
)

app.include_router(nlp_router)


@app.get("/health")
async def health() -> dict[str, str]:
    return {"status": "ok"}
