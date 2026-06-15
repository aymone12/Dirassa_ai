from __future__ import annotations

import argparse
import json
from datetime import date
from pathlib import Path

from ai_client import BluesMindClient, GoogleAiClient


ROOT_DIR = Path(__file__).resolve().parents[2]
OUTPUT_DIR = ROOT_DIR / "storage" / "app" / "ai-jobs"


def write_output(name: str, content: str) -> Path:
    OUTPUT_DIR.mkdir(parents=True, exist_ok=True)
    output_path = OUTPUT_DIR / f"{date.today().isoformat()}-{name}.md"
    output_path.write_text(content, encoding="utf-8")
    return output_path


def build_exercise_prompt(subject: str, level: str, count: int) -> str:
    return (
        "Generate Moroccan curriculum exercise drafts as JSON. "
        f"Subject: {subject}. Level: {level}. Count: {count}. "
        "Each item must include type, question, options, correct_answer, explanation, difficulty, and points."
    )


def build_study_plan_prompt(level: str, weak_subjects: list[str], hours: int) -> str:
    subjects = ", ".join(weak_subjects) if weak_subjects else "general revision"
    return (
        "Create a 7-day study plan for a Moroccan student. "
        f"Level: {level}. Available hours per day: {hours}. Weak subjects: {subjects}. "
        "Return JSON with days, morning_session, afternoon_session, evening_session, and tasks."
    )


def get_client(provider: str):
    if provider == "google":
        return GoogleAiClient()

    return BluesMindClient()


def run() -> None:
    parser = argparse.ArgumentParser(description="Offline AI content jobs for Dirassa AI.")
    parser.add_argument("job", choices=["exercise-drafts", "study-plan"])
    parser.add_argument("--provider", choices=["bluesmind", "google"], default="bluesmind")
    parser.add_argument("--subject", default="Mathematiques")
    parser.add_argument("--level", default="2eme_annee_bac")
    parser.add_argument("--count", type=int, default=5)
    parser.add_argument("--hours", type=int, default=2)
    parser.add_argument("--weak-subjects", default="Math,SVT")
    args = parser.parse_args()

    client = get_client(args.provider)

    if args.job == "exercise-drafts":
        prompt = build_exercise_prompt(args.subject, args.level, args.count)
        name = f"exercise-drafts-{args.subject.lower()}"
    else:
        prompt = build_study_plan_prompt(args.level, args.weak_subjects.split(","), args.hours)
        name = f"study-plan-{args.level}"

    if args.provider == "google":
        content = client.generate(prompt)
    else:
        content = client.chat(
            prompt=prompt,
            system="You create safe, structured learning content for Moroccan students. Return valid JSON when asked.",
        )

    output_path = write_output(name, content)
    print(json.dumps({"output": str(output_path), "provider": args.provider}, ensure_ascii=False))


if __name__ == "__main__":
    run()
