#!/usr/bin/env python3
"""Arabic-first YouTube Data API v3 ranker for Moroccan BAC lessons."""

from __future__ import annotations

import datetime as dt
import json
import re
import sys
import urllib.parse
import urllib.request


SUBJECTS = {
    "Langue Arabe": {
        "ar": "اللغة العربية",
        "positive": ["اللغة العربية", "العربية", "النصوص", "النحو", "الصرف", "البلاغة", "الأولى باك"],
        "negative": ["رياضيات", "فيزياء", "كيمياء", "svt"],
    },
    "Éducation Islamique": {
        "ar": "التربية الإسلامية",
        "positive": ["التربية الإسلامية", "الإسلامية", "مدخل", "الأولى باك", "الجهوي"],
        "negative": ["رياضيات", "فيزياء", "كيمياء", "svt"],
    },
    "Histoire-Géographie": {
        "ar": "التاريخ والجغرافيا",
        "positive": ["التاريخ", "الجغرافيا", "الأولى باك", "الجهوي", "وثائق"],
        "negative": ["رياضيات", "فيزياء", "كيمياء", "svt"],
    },
    "Français": {
        "ar": "اللغة الفرنسية",
        "positive": ["اللغة الفرنسية", "français", "production écrite", "الأولى باك", "الجهوي"],
        "negative": ["رياضيات", "فيزياء", "كيمياء", "svt"],
    },
    "Mathématiques": {
        "ar": "الرياضيات",
        "positive": ["الرياضيات", "الثانية باك", "علوم فيزيائية", "النهايات", "الاشتقاق", "الدوال"],
        "negative": ["svt", "علوم الحياة", "فلسفة"],
    },
    "Physique-Chimie": {
        "ar": "الفيزياء والكيمياء",
        "positive": ["الفيزياء", "الكيمياء", "الثانية باك", "علوم فيزيائية"],
        "negative": ["رياضيات", "svt", "فلسفة"],
    },
    "SVT": {
        "ar": "علوم الحياة والأرض",
        "positive": ["علوم الحياة والأرض", "علوم الحياة", "علوم الأرض", "الثانية باك", "الوراثة"],
        "negative": ["رياضيات", "فيزياء", "كيمياء", "فلسفة"],
    },
    "Philosophie": {
        "ar": "الفلسفة",
        "positive": ["الفلسفة", "الثانية باك", "مجزوءة", "منهجية", "علوم فيزيائية"],
        "negative": ["رياضيات", "فيزياء", "كيمياء", "svt"],
    },
    "Anglais": {
        "ar": "اللغة الإنجليزية",
        "positive": ["اللغة الإنجليزية", "english", "الثانية باك", "writing", "grammar"],
        "negative": ["رياضيات", "فيزياء", "كيمياء", "svt"],
    },
}


def api_get(base_url: str, endpoint: str, params: dict) -> dict:
    url = f"{base_url.rstrip('/')}/{endpoint}?{urllib.parse.urlencode(params)}"
    with urllib.request.urlopen(url, timeout=15) as response:
        return json.loads(response.read().decode("utf-8"))


def normalize(value: str) -> str:
    value = (value or "").lower()
    value = value.translate(str.maketrans("àâäçéèêëîïôöùûü", "aaaceeeeii oouuu".replace(" ", "")))
    return re.sub(r"\s+", " ", value).strip()


def contains_arabic(value: str) -> bool:
    return bool(re.search(r"[\u0600-\u06FF]", value or ""))


def contains_any(haystack: str, needles: list[str]) -> bool:
    text = normalize(haystack)
    return any(normalize(needle) in text for needle in needles if needle)


def parse_duration_minutes(duration: str) -> int:
    match = re.match(r"PT(?:(\d+)H)?(?:(\d+)M)?(?:(\d+)S)?", duration or "")
    if not match:
        return 0
    hours, minutes, seconds = (int(value or 0) for value in match.groups())
    return hours * 60 + minutes + (1 if seconds >= 30 else 0)


def lesson_coverage(lesson_title: str, haystack: str) -> float:
    stop = {"cours", "شرح", "درس", "باك", "المغرب", "maroc", "avec", "pour"}
    tokens = [token for token in re.split(r"[^\w\u0600-\u06FF]+", normalize(lesson_title)) if len(token) >= 3 and token not in stop]
    if not tokens:
        return 0.0
    hits = sum(1 for token in tokens if token in normalize(haystack))
    return hits / len(tokens)


def build_queries(subject: str, lesson_title: str, year: int, track: str, difficulty: str) -> list[str]:
    profile = SUBJECTS.get(subject, {"ar": subject, "positive": [subject]})
    subject_ar = profile["ar"]
    year_ar = "الأولى باك" if year == 1 else "الثانية باك"
    track_ar = "علوم فيزيائية" if track == "sciences_physiques" else ""
    difficulty_ar = {
        "beginner": "شرح مبسط",
        "easy": "شرح مبسط",
        "advanced": "تمارين صعبة",
        "hard": "تمارين صعبة",
    }.get(difficulty, "شرح واضح")

    return list(dict.fromkeys([
        f"{subject_ar} {year_ar} {track_ar} {lesson_title} المغرب {difficulty_ar}",
        f"{lesson_title} {subject_ar} {year_ar} المغرب {difficulty_ar}",
        f"{subject_ar} {year_ar} باك المغرب {lesson_title}",
    ]))


def fetch_top_comments(base_url: str, api_key: str, video_id: str) -> list[dict]:
    try:
        payload = api_get(base_url, "commentThreads", {
            "part": "snippet",
            "videoId": video_id,
            "order": "relevance",
            "maxResults": 5,
            "key": api_key,
        })
    except Exception:
        return []

    comments = []
    for item in payload.get("items", []):
        snippet = item.get("snippet", {}).get("topLevelComment", {}).get("snippet", {})
        comments.append({
            "text": (snippet.get("textOriginal") or "")[:240],
            "likes": int(snippet.get("likeCount", 0) or 0),
        })
    return comments


def reject_reason(video: dict, subject: str) -> str | None:
    profile = SUBJECTS.get(subject, {"negative": []})
    text = " ".join([video.get("title", ""), video.get("description", ""), video.get("channel", "")])

    if int(video.get("view_count", 0)) < 5000:
        return "views_below_5000"
    if int(video.get("duration_minutes", 0)) < 4:
        return "duration_below_4_minutes"
    if not contains_arabic(text):
        return "arabic_language_missing"
    if int(video.get("comment_count", 0)) <= 0:
        return "comments_disabled"
    if video.get("live_broadcast") not in (None, "none"):
        return "live_stream"
    if int(video.get("duration_minutes", 0)) <= 1 or "shorts" in normalize(text):
        return "shorts"
    if not video.get("thumbnail"):
        return "low_quality_thumbnail"
    if contains_any(text, profile.get("negative", [])):
        return "wrong_subject"

    return None


def channel_authority(video: dict, comments: list[dict]) -> float:
    helpful_words = ["شكرا", "ممتاز", "واضح", "فهمت", "جزاك", "شرح رائع", "الله يرحم"]
    helpful_comment_bonus = 5000 if any(contains_any(comment.get("text", ""), helpful_words) for comment in comments) else 0

    return min(
        100000,
        (int(video.get("view_count", 0)) * 0.02)
        + (int(video.get("like_count", 0)) * 2)
        + (int(video.get("comment_count", 0)) * 10)
        + helpful_comment_bonus,
    )


def recency(video: dict) -> float:
    year = int((video.get("published_at") or "2000")[:4])
    age = max(0, dt.datetime.utcnow().year - year)
    return max(0, 100000 - (age * 12000))


def score_video(video: dict, subject: str, lesson_title: str, comments: list[dict]) -> float:
    text = " ".join([video.get("title", ""), video.get("description", ""), video.get("channel", "")])
    profile = SUBJECTS.get(subject, {"positive": [subject]})
    base_score = (
        (int(video.get("view_count", 0)) * 0.35)
        + (int(video.get("comment_count", 0)) * 0.20)
        + (int(video.get("like_count", 0)) * 0.15)
        + (channel_authority(video, comments) * 0.20)
        + (recency(video) * 0.10)
    )
    relevance = 1 + lesson_coverage(lesson_title, text)
    if contains_any(text, profile.get("positive", [])):
        relevance += 0.35
    if contains_any(text, ["باك", "المغرب", "الجهوي", "الوطني"]):
        relevance += 0.20

    return round(base_score * relevance, 2)


def main() -> None:
    request = json.loads(sys.stdin.read() or "{}")
    api_key = request.get("api_key") or ""
    base_url = request.get("base_url") or "https://www.googleapis.com/youtube/v3"
    lesson_title = request.get("lesson_title") or ""
    subject = request.get("subject") or ""
    learner_level = request.get("learner_level") or "intermediate"
    year = int(request.get("student_year") or 2)
    track = request.get("track") or "sciences_physiques"
    include_comments = bool(request.get("include_comments", False))

    if not api_key:
        print(json.dumps({"ok": False, "reason": "Missing YouTube API key."}))
        return

    candidates: dict[str, dict] = {}
    for query in build_queries(subject, lesson_title, year, track, learner_level):
        try:
            payload = api_get(base_url, "search", {
                "part": "id",
                "q": query,
                "type": "video",
                "videoDuration": "medium",
                "relevanceLanguage": "ar",
                "regionCode": "MA",
                "maxResults": 5,
                "key": api_key,
            })
        except Exception as exc:
            print(json.dumps({"ok": False, "reason": f"YouTube search failed: {exc}"}))
            return

        for item in payload.get("items", []):
            video_id = item.get("id", {}).get("videoId")
            if video_id:
                candidates[video_id] = {"id": video_id}

    if not candidates:
        print(json.dumps({"ok": False, "reason": "No YouTube candidates found."}))
        return

    details = api_get(base_url, "videos", {
        "part": "snippet,contentDetails,statistics,status",
        "id": ",".join(list(candidates.keys())[:25]),
        "key": api_key,
    })

    ranked = []
    rejected = []
    for item in details.get("items", []):
        snippet = item.get("snippet", {})
        stats = item.get("statistics", {})
        video = {
            "id": item.get("id"),
            "title": snippet.get("title", ""),
            "description": snippet.get("description", ""),
            "channel": snippet.get("channelTitle", ""),
            "published_at": snippet.get("publishedAt", ""),
            "duration_minutes": parse_duration_minutes(item.get("contentDetails", {}).get("duration", "")),
            "view_count": int(stats.get("viewCount", 0) or 0),
            "like_count": int(stats.get("likeCount", 0) or 0),
            "comment_count": int(stats.get("commentCount", 0) or 0),
            "live_broadcast": snippet.get("liveBroadcastContent"),
            "thumbnail": snippet.get("thumbnails", {}).get("medium", {}).get("url"),
            "youtube_url": f"https://www.youtube.com/watch?v={item.get('id')}",
        }
        reason = reject_reason(video, subject)
        if reason:
            video["rejected_reason"] = reason
            rejected.append(video)
            continue

        comments = fetch_top_comments(base_url, api_key, video["id"]) if include_comments else []
        video["top_comments"] = comments
        video["score"] = score_video(video, subject, lesson_title, comments)
        video["embed_url"] = f"https://www.youtube-nocookie.com/embed/{video['id']}?rel=0&modestbranding=1&enablejsapi=1"
        ranked.append(video)

    ranked.sort(key=lambda row: row["score"], reverse=True)
    top_five = ranked[:5]

    if not top_five:
        print(json.dumps({"ok": False, "reason": "No high-confidence Arabic curriculum video found.", "rejected": rejected[:5]}, ensure_ascii=False))
        return

    print(json.dumps({"ok": True, "video": top_five[0], "top_videos": top_five, "rejected": rejected[:5]}, ensure_ascii=False))


if __name__ == "__main__":
    main()
