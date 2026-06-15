#!/usr/bin/env python3
"""Generate a Moroccan BAC study planner by profile, exam type, and priority score."""

from __future__ import annotations

import datetime as dt
import json
import sys
from zoneinfo import ZoneInfo


TZ = ZoneInfo("Africa/Casablanca")

REGIONAL_SUBJECTS = {
    "Arabic Language & Literature",
    "Islamic Education",
    "French",
    "History-Geography",
}

SUBJECT_KEYS = {
    "Mathematics": "math",
    "Physics & Chemistry": "pc",
    "Life & Earth Sciences": "svt",
    "Arabic Language & Literature": "arabe",
    "Arabic Literature": "arabe",
    "Islamic Education": "islamic",
    "French": "francais",
    "History-Geography": "history_geography",
    "English": "anglais",
    "Philosophy": "philo",
    "Economics & Management": "economics",
}

PLANNER_LABELS = {
    "Mathematics": "Mathématiques",
    "Physics & Chemistry": "Physique-Chimie",
    "Life & Earth Sciences": "SVT",
    "Arabic Language & Literature": "Langue Arabe",
    "Arabic Literature": "Langue Arabe",
    "Islamic Education": "Éducation Islamique",
    "French": "Français",
    "History-Geography": "Histoire-Géographie",
    "English": "Anglais",
    "Philosophy": "Philosophie",
    "Economics & Management": "Économie",
}

TYPE_LABELS = {
    "lesson": "New lesson",
    "practice": "Exercises",
    "revision": "Revision",
    "mock_exam": "Mock Exam",
    "deep_study": "Deep Study Session",
    "ai_quiz": "Quiz IA",
    "weak_subject": "Weak Subject",
}

XP_REWARDS = {
    "lesson": 50,
    "deep_study": 150,
    "practice": 20,
    "revision": 30,
    "mock_exam": 200,
    "ai_quiz": 100,
    "weak_subject": 120,
}


def parse_time(value: str | None, fallback: str) -> dt.time:
    raw = value or fallback
    hour, minute = [int(part) for part in raw[:5].split(":")]
    return dt.time(hour=hour, minute=minute, tzinfo=TZ)


def combine(day: dt.date, time_value: dt.time) -> dt.datetime:
    return dt.datetime.combine(day, time_value).replace(tzinfo=TZ)


def add_minutes(value: dt.datetime, minutes: int) -> dt.datetime:
    return value + dt.timedelta(minutes=minutes)


def minutes_between(start: dt.datetime, end: dt.datetime) -> int:
    return max(0, int((end - start).total_seconds() // 60))


def subject_en(subject: dict) -> str:
    return subject.get("en") or subject.get("name") or "Mixed Review"


def planner_subject_name(subject: dict) -> str:
    return subject.get("name") or PLANNER_LABELS.get(subject_en(subject), subject_en(subject))


def official_subjects(student_year: int, selected_subjects: list[dict]) -> list[dict]:
    if selected_subjects:
        return selected_subjects

    if student_year == 1:
        return [{"en": subject, "name": PLANNER_LABELS.get(subject, subject), "coeff": None} for subject in REGIONAL_SUBJECTS]

    fallback = ["Mathematics", "Physics & Chemistry", "Life & Earth Sciences", "Philosophy", "English"]
    return [{"en": subject, "name": PLANNER_LABELS.get(subject, subject), "coeff": 2} for subject in fallback]


def subject_level(payload: dict, subject: dict) -> int | None:
    levels = (payload.get("subject_levels") or {}).get("levels") or {}
    key = SUBJECT_KEYS.get(subject_en(subject), subject_en(subject).lower())
    value = levels.get(key) or levels.get(subject_en(subject)) or levels.get(PLANNER_LABELS.get(subject_en(subject), ""))

    try:
        return int(value) if value is not None else None
    except (TypeError, ValueError):
        return None


def subject_progress(queue: list[dict], subject: dict) -> tuple[int, int, int]:
    subject_name = subject_en(subject)
    items = [item for item in queue if item.get("subject") == subject_name]
    completed = len([item for item in items if item.get("status") == "completed"])
    unfinished = len(items) - completed
    progress = round((completed / len(items)) * 100) if items else 0
    return completed, unfinished, progress


def exam_context(student_year: int, subject: dict) -> str:
    if student_year == 1 and subject_en(subject) in REGIONAL_SUBJECTS:
        return "Regional"

    if student_year == 1:
        return "Main Sciences"

    return "National"


def exam_weight(student_year: int, subject: dict) -> float:
    if student_year == 1:
        return 10.0 if subject_en(subject) in REGIONAL_SUBJECTS else 5.0

    coeff = subject.get("coeff")
    try:
        coeff_value = float(coeff)
    except (TypeError, ValueError):
        coeff_value = 2.0

    return max(6.0, min(10.0, 4.0 + coeff_value))


def priority_for_subject(payload: dict, subject: dict, queue: list[dict]) -> dict:
    student_year = int(payload.get("bac_year") or 2)
    level = subject_level(payload, subject)
    weakness = float((6 - level) * 2) if level else 6.0
    _completed, unfinished, progress = subject_progress(queue, subject)
    unfinished_score = min(10.0, max(1.0, unfinished * 2.0)) if unfinished else 1.0
    proximity = 8.0 if student_year == 1 else 9.0
    weight = exam_weight(student_year, subject)
    priority = (weight * 0.4) + (weakness * 0.3) + (proximity * 0.2) + (unfinished_score * 0.1)

    return {
        "subject": subject,
        "exam_context": exam_context(student_year, subject),
        "exam_weight": round(weight, 1),
        "weakness_score": round(weakness, 1),
        "exam_date_proximity": round(proximity, 1),
        "unfinished_lessons": unfinished,
        "unfinished_score": round(unfinished_score, 1),
        "priority_score": round(priority, 1),
        "progress_percent": progress,
    }


def next_learning_session(queue: list[dict], subject_name: str, used_lesson_ids: set[str], preferred_type: str) -> dict | None:
    matches = [
        session for session in queue
        if session.get("subject") == subject_name
        and session.get("status") != "completed"
        and session.get("lesson_id") not in used_lesson_ids
    ]

    for session in matches:
        if session.get("type", "lesson") == preferred_type:
            return session

    return matches[0] if matches else None


def pick_subject(scored_subjects: list[dict], counts: dict[str, int], student_year: int, regional_minutes: int, total_minutes: int) -> dict:
    regional = [item for item in scored_subjects if subject_en(item["subject"]) in REGIONAL_SUBJECTS]
    main = [item for item in scored_subjects if subject_en(item["subject"]) not in REGIONAL_SUBJECTS]

    if student_year == 1 and regional and main:
        regional_ratio = regional_minutes / max(1, total_minutes)
        pool = regional if regional_ratio < 0.45 else main
    else:
        pool = scored_subjects

    return max(
        pool,
        key=lambda item: item["priority_score"] - (counts.get(subject_en(item["subject"]), 0) * 0.7),
    )


def make_session(day: dt.date, start: dt.datetime, minutes: int, priority: dict, learning: dict | None, session_type: str, label: str) -> dict:
    end = add_minutes(start, minutes)
    subject = priority["subject"]
    name = subject_en(subject)
    next_lesson = learning.get("title") if learning else label

    return {
        "date": day.isoformat(),
        "start": start.strftime("%H:%M"),
        "end": end.strftime("%H:%M"),
        "slot": f"{start.strftime('%H:%M')}-{end.strftime('%H:%M')}",
        "subject": learning.get("metadata", {}).get("subject_name") if learning else planner_subject_name(subject),
        "subject_name": learning.get("metadata", {}).get("subject_name") if learning else planner_subject_name(subject),
        "subject_en": learning.get("subject") if learning else name,
        "subject_icon": learning.get("metadata", {}).get("subject_icon") if learning else subject.get("icon"),
        "coefficient": learning.get("metadata", {}).get("coefficient") if learning else subject.get("coeff"),
        "label": next_lesson,
        "lesson_ids": [learning["lesson_id"]] if learning and learning.get("lesson_id") else [],
        "chapter": learning.get("chapter") if learning else None,
        "session_number": learning.get("session_number") if learning else None,
        "type": session_type,
        "is_day_off": start.isoweekday() >= 6,
        "timezone": "Africa/Casablanca",
        "exam_context": priority["exam_context"],
        "exam_weight": priority["exam_weight"],
        "weakness_score": priority["weakness_score"],
        "exam_date_proximity": priority["exam_date_proximity"],
        "unfinished_lessons": priority["unfinished_lessons"],
        "priority_score": priority["priority_score"],
        "progress_percent": priority["progress_percent"],
        "xp_reward": XP_REWARDS.get(session_type, 50),
        "next_lesson": next_lesson,
    }


def daily_blocks(day: dt.date, school_start: dt.time, school_end: dt.time, study_start: dt.datetime, study_end: dt.datetime, has_school: bool) -> list[dict]:
    blocks = [
        block(day, "Morning", combine(day, dt.time(7, 0, tzinfo=TZ)), combine(day, dt.time(8, 0, tzinfo=TZ)), "Preparation"),
        block(day, "Prayer", combine(day, dt.time(18, 0, tzinfo=TZ)), combine(day, dt.time(18, 20, tzinfo=TZ)), "Prayer"),
        block(day, "Lunch", combine(day, dt.time(13, 0, tzinfo=TZ)), combine(day, dt.time(13, 45, tzinfo=TZ)), "Lunch"),
        block(day, "Dinner", combine(day, dt.time(21, 30, tzinfo=TZ)), combine(day, dt.time(22, 0, tzinfo=TZ)), "Dinner"),
        block(day, "Sleep", combine(day, dt.time(22, 30, tzinfo=TZ)), combine(day + dt.timedelta(days=1), dt.time(6, 30, tzinfo=TZ)), "Sleep"),
    ]

    if has_school:
        blocks.append(block(day, "School", combine(day, school_start), combine(day, school_end), "Lycée"))

    blocks.append(block(day, "Study", study_start, study_end, "AI Study Plan"))
    return sorted(blocks, key=lambda item: item["start"])


def block(day: dt.date, block_type: str, start: dt.datetime, end: dt.datetime, label: str) -> dict:
    return {
        "date": day.isoformat(),
        "type": block_type,
        "label": label,
        "start": start.isoformat(),
        "end": end.isoformat(),
        "timezone": "Africa/Casablanca",
    }


def weekday_start(day: dt.date, preferred: dt.time, arrival_home: dt.time, has_school: bool) -> dt.datetime:
    if not has_school:
        return combine(day, dt.time(10, 0, tzinfo=TZ))

    preferred_dt = combine(day, preferred)
    arrival_ready = add_minutes(combine(day, arrival_home), 30)
    return max(preferred_dt, arrival_ready)


def planned_slots(day: dt.date, preferred: dt.time, arrival_home: dt.time, daily_hours: int, has_school: bool) -> list[tuple[dt.datetime, int, str]]:
    iso = day.isoweekday()

    if iso == 6:
        return [
            (combine(day, dt.time(15, 0, tzinfo=TZ)), 120, "deep_study"),
            (combine(day, dt.time(17, 15, tzinfo=TZ)), 60, "practice"),
            (combine(day, dt.time(18, 30, tzinfo=TZ)), 30, "ai_quiz"),
            (combine(day, dt.time(19, 0, tzinfo=TZ)), 60, "weak_subject"),
        ]

    if not has_school:
        return [
            (combine(day, dt.time(10, 0, tzinfo=TZ)), 90, "revision"),
            (combine(day, dt.time(16, 0, tzinfo=TZ)), 90, "mock_exam"),
        ]

    start = weekday_start(day, preferred, arrival_home, has_school)

    if daily_hours <= 1:
        return [(start, 60, "lesson"), (add_minutes(start, 60), 15, "ai_quiz")]

    return [
        (start, 60, "lesson"),
        (add_minutes(start, 75), 60, "practice"),
        (add_minutes(start, 135), 15, "ai_quiz"),
    ]


def generate(payload: dict) -> dict:
    student_year = int(payload.get("bac_year") or 2)
    track = payload.get("track") or "sciences_physiques"
    subjects = official_subjects(student_year, payload.get("selected_subjects") or [])
    queue = payload.get("learning_queue") or []
    week_start = dt.date.fromisoformat(payload.get("week_start"))
    school_start = parse_time(payload.get("school_start_time"), "08:00")
    school_end = parse_time(payload.get("school_end_time"), "17:00")
    arrival_home = parse_time(payload.get("arrival_home_time"), payload.get("preferred_study_start") or "20:00")
    preferred = parse_time(payload.get("preferred_study_start"), "20:30")
    daily_hours = max(1, int(payload.get("daily_study_hours") or 2))
    school_days = {int(day) for day in payload.get("school_days") or [1, 2, 3, 4, 5, 6]}
    scored_subjects = sorted(
        [priority_for_subject(payload, subject, queue) for subject in subjects],
        key=lambda item: item["priority_score"],
        reverse=True,
    )
    used_lesson_ids: set[str] = set()
    subject_counts: dict[str, int] = {}
    sessions = []
    blocks = []
    regional_minutes = 0
    planned_minutes = 0

    for offset in range(7):
        day = week_start + dt.timedelta(days=offset)
        iso = day.isoweekday()
        has_school = iso in school_days
        slots = planned_slots(day, preferred, arrival_home, daily_hours, has_school)

        if not slots:
            continue

        day_start = slots[0][0]
        day_end = add_minutes(slots[-1][0], slots[-1][1])
        blocks.extend(daily_blocks(day, school_start, school_end, day_start, day_end, has_school))

        for start, minutes, session_type in slots:
            priority = pick_subject(scored_subjects, subject_counts, student_year, regional_minutes, planned_minutes)
            subject = priority["subject"]
            name = subject_en(subject)
            preferred_type = "practice" if session_type in {"practice", "ai_quiz"} else "lesson"
            learning = next_learning_session(queue, name, used_lesson_ids, preferred_type)

            if learning and learning.get("lesson_id"):
                used_lesson_ids.add(learning["lesson_id"])

            if name in REGIONAL_SUBJECTS:
                regional_minutes += minutes

            planned_minutes += minutes

            subject_counts[name] = subject_counts.get(name, 0) + 1
            label = TYPE_LABELS.get(session_type, "Study")
            sessions.append(make_session(day, start, minutes, priority, learning, session_type, label))

    return {
        "ok": True,
        "timezone": "Africa/Casablanca",
        "student_year": student_year,
        "track": track,
        "subjects": subjects,
        "sessions": sessions,
        "daily_blocks": blocks,
        "priority_algorithm": {
            "exam_weight": 0.4,
            "student_weakness": 0.3,
            "exam_date_proximity": 0.2,
            "unfinished_lessons": 0.1,
        },
        "regional_time_share": round(regional_minutes / max(1, planned_minutes), 2) if student_year == 1 else 0,
        "national_time_share": 1 if student_year == 2 else 0,
    }


def main() -> None:
    payload = json.loads(sys.stdin.read() or "{}")
    try:
        print(json.dumps(generate(payload), ensure_ascii=False))
    except Exception as exc:
        print(json.dumps({"ok": False, "reason": str(exc)}, ensure_ascii=False))


if __name__ == "__main__":
    main()
