# Dirassa AI Python Jobs

These scripts run offline AI jobs for content generation experiments. They read keys from the project `.env` file and write outputs to `storage/app/ai-jobs`.

Required local `.env` keys:

```env
GOOGLE_AI_API_KEY=
GOOGLE_AI_BASE_URL=https://generativelanguage.googleapis.com/v1beta
GOOGLE_AI_MODEL=gemini-1.5-flash

BLUESMIND_API_KEY=
BLUESMIND_BASE_URL=https://api.bluesmind.com/v1
BLUESMIND_MODEL=gpt-4o
BLUESMIND_FALLBACK_MODEL=gpt-5
```

Examples:

```bash
python scripts/ai_jobs/generate_learning_content.py exercise-drafts --provider bluesmind --subject Math --level 2eme_annee_bac --count 5
python scripts/ai_jobs/generate_learning_content.py study-plan --provider google --level 2eme_annee_bac --hours 3 --weak-subjects Math,SVT,PC
```
