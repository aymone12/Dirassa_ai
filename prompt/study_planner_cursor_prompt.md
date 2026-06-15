# Study Planner — Full Cursor Implementation Prompt
# Tools / Calendar Page + Lesson Flow + Quiz + Points System

---

## CONTEXT

You are extending an existing AI study planner project. The feature to build is the
**Tools / Calendar page** — the main interactive view students use every day.

This page must:
1. Show a weekly/daily calendar of study sessions
2. Let students click a day/session to open a lesson detail panel
3. Play a YouTube video for each lesson (30-min sessions, long videos split across days)
4. After the video ends, automatically show an exercise/quiz
5. Score the quiz and show emoji feedback based on score
6. Award points (used in a Python-based leaderboard/emoji system)
7. Save all progress to the database

---

## TECH STACK

- **Frontend**: React + laravel + Tailwind CSS
- **Backend**: Python (FastAPI or Django — whichever is already in your project)
- **Database**: MySQL
- **Video**: YouTube IFrame API
- **Points engine**: Python (backend)

If your project already uses a different stack, adapt accordingly but preserve all logic.

---

## PAGE STRUCTURE

```
/tools  (or /planner, /dashboard — match your existing route)
├── CalendarHeader      (month nav, view toggle: Day / Week / Month)
├── FilterBar           (chips: All, Completed, In Progress, Not Started, Exam Prep, National Exam, School Exam)
├── WeekGrid            (7-column calendar with time slots)
│   └── LessonBlock     (colored block per session, click to open panel)
└── DayPanel (right sidebar or bottom sheet on mobile)
    ├── DayHeader        (date, session count, progress bar)
    ├── LessonList       (list of sessions for the day)
    └── ActiveLesson     (expanded: video player + quiz + score banner)
```

---

## DATABASE SCHEMA

### Tables to add (Python/SQLAlchemy models or Django models):

```python
class StudySession(Base):
    __tablename__ = "study_sessions"
    id = Column(UUID, primary_key=True, default=uuid4)
    student_id = Column(UUID, ForeignKey("users.id"))
    subject = Column(String)          # "Mathématiques", "Physique", etc.
    lesson_title = Column(String)     # "Les Fonctions Affines"
    lesson_language = Column(String)  # "fr" or "ar"
    scheduled_date = Column(Date)
    scheduled_time = Column(Time)
    duration_minutes = Column(Integer, default=30)
    video_url = Column(String)        # YouTube URL
    video_start_seconds = Column(Integer, default=0)   # for split videos
    video_end_seconds = Column(Integer, nullable=True)  # 2700 = 45min cap
    status = Column(Enum("not_started","in_progress","completed"), default="not_started")
    completion_percentage = Column(Float, default=0.0)
    session_type = Column(Enum("lesson","exam_prep","national_exam","school_exam"), default="lesson")
    color_code = Column(String)       # hex color per subject

class QuizAttempt(Base):
    __tablename__ = "quiz_attempts"
    id = Column(UUID, primary_key=True, default=uuid4)
    session_id = Column(UUID, ForeignKey("study_sessions.id"))
    student_id = Column(UUID, ForeignKey("users.id"))
    score_percentage = Column(Float)   # 0–100
    points_earned = Column(Integer)
    completed_at = Column(DateTime, default=datetime.utcnow)
    answers = Column(JSONB)            # [{question_id, selected, correct}]

class StudentPoints(Base):
    __tablename__ = "student_points"
    id = Column(UUID, primary_key=True, default=uuid4)
    student_id = Column(UUID, ForeignKey("users.id"), unique=True)
    total_points = Column(Integer, default=0)
    streak_days = Column(Integer, default=0)
    last_activity = Column(Date)
    level = Column(Integer, default=1)  # computed from total_points
```

---

## PYTHON POINTS ENGINE

Create `services/points_engine.py`:

```python
from dataclasses import dataclass
from typing import Literal

EmojiTier = Literal["excellent", "good", "warning", "retry"]

@dataclass
class ScoreResult:
    score_pct: float
    points: int
    tier: EmojiTier
    emoji: str
    title: str
    message: str
    color: str  # tailwind/hex for UI

SCORE_TIERS = [
    # (min_score, max_score, tier, emoji, title, message, color, base_points)
    (70, 101, "excellent", "🎉", "Excellent!", "Great work — lesson marked complete.", "#1D9E75", 10),
    (55,  70, "good",      "👍", "Good job",   "Almost there — keep practicing.",       "#639922", 7),
    (25,  55, "warning",   "🤔", "Keep trying","Review the key points and try again.",  "#EF9F27", 4),
    (0,   25, "retry",     "😟", "Let's retry","Watch the video again to understand.",  "#E24B4A", 1),
]

def evaluate_score(score_pct: float) -> ScoreResult:
    for min_s, max_s, tier, emoji, title, msg, color, pts in SCORE_TIERS:
        if min_s <= score_pct < max_s:
            bonus = 5 if score_pct >= 90 else 0  # perfect score bonus
            return ScoreResult(
                score_pct=score_pct,
                points=pts + bonus,
                tier=tier,
                emoji=emoji,
                title=title,
                message=msg,
                color=color,
            )

def compute_level(total_points: int) -> int:
    """Level up every 100 points."""
    return max(1, total_points // 100)

async def award_points(db, student_id: str, points: int) -> dict:
    """Add points to student, update streak, return new totals."""
    record = await db.get(StudentPoints, student_id)
    if not record:
        record = StudentPoints(student_id=student_id)
        db.add(record)
    
    today = date.today()
    if record.last_activity == today - timedelta(days=1):
        record.streak_days += 1
    elif record.last_activity != today:
        record.streak_days = 1
    
    record.total_points += points
    record.last_activity = today
    record.level = compute_level(record.total_points)
    
    await db.commit()
    return {
        "total_points": record.total_points,
        "streak_days": record.streak_days,
        "level": record.level,
    }
```

---

## BACKEND API ENDPOINTS

Add these to your FastAPI/Django router:

```python
# GET /api/sessions?date=2025-06-10&student_id=...
# Returns all sessions for a week around the given date

# GET /api/sessions/{session_id}
# Returns session detail with video URL and quiz questions

# PATCH /api/sessions/{session_id}/progress
# Body: { completion_percentage: float, status: string }
# Called every 5 seconds while video plays

# POST /api/quiz/{session_id}/submit
# Body: { answers: [{question_id, selected_answer}] }
# Returns: ScoreResult + points_earned + new_total_points
# Internally calls evaluate_score() and award_points()

# GET /api/student/{student_id}/stats
# Returns: total_points, level, streak_days, sessions_completed
```

---

## REACT COMPONENTS

### 1. CalendarPage.tsx (main page)

```tsx
// State:
const [currentWeek, setCurrentWeek] = useState(startOfWeek(new Date()))
const [viewMode, setViewMode] = useState<'day'|'week'|'month'>('week')
const [activeFilter, setActiveFilter] = useState('all')
const [selectedSession, setSelectedSession] = useState<Session | null>(null)
const { data: sessions } = useQuery(['sessions', currentWeek], 
  () => fetchSessions(currentWeek))

// Layout: two-column on desktop (calendar left, day panel right)
// On mobile: calendar top, day panel as bottom sheet
```

### 2. WeekGrid.tsx

```tsx
// Render a 7-column grid with hourly time slots (7AM–9PM)
// Each LessonBlock is absolutely positioned based on scheduled_time + duration
// Color-code by subject using subject_color_map:
const SUBJECT_COLORS = {
  "Mathématiques": { bg: "#B5D4F4", text: "#0C447C" },
  "Physique":      { bg: "#C0DD97", text: "#27500A" },
  "Français":      { bg: "#F5C4B3", text: "#712B13" },
  "Histoire":      { bg: "#CECBF6", text: "#3C3489" },
  "SVT":           { bg: "#9FE1CB", text: "#085041" },
  // add more subjects
}
// Completed sessions override to green: bg "#9FE1CB", text "#085041", show ✓
```

### 3. DayPanel.tsx

```tsx
// Shows when a day is clicked
// Header: date, count of sessions, progress bar (completed/total)
// List of LessonRows (see below)
// When a lesson is selected → ActiveLesson expands below
```

### 4. LessonRow.tsx

```tsx
// Status dot color:
// not_started → gray border circle
// in_progress → blue filled dot
// completed   → green filled dot
// quiz_failed → orange filled dot

// Right side:
// completed: score pill (color based on tier: green ≥70, orange 25–55, red <25)
// not_started / in_progress: ▶ play button
```

### 5. ActiveLesson.tsx — THE CORE COMPONENT

```tsx
type ActiveLessonProps = { session: Session }

export function ActiveLesson({ session }: ActiveLessonProps) {
  const [phase, setPhase] = useState<'video'|'quiz'|'result'>('video')
  const [quizAnswers, setQuizAnswers] = useState<Record<string,string>>({})
  const [scoreResult, setScoreResult] = useState<ScoreResult | null>(null)
  const playerRef = useRef<YT.Player | null>(null)

  // YouTube IFrame API
  useEffect(() => {
    loadYouTubeAPI().then(() => {
      playerRef.current = new YT.Player('yt-player', {
        videoId: extractVideoId(session.video_url),
        playerVars: {
          start: session.video_start_seconds,
          end: session.video_end_seconds ?? undefined,
          rel: 0, modestbranding: 1,
        },
        events: {
          onStateChange: handlePlayerStateChange,
        }
      })
    })
  }, [session.id])

  // Track progress every 5s
  useEffect(() => {
    const interval = setInterval(async () => {
      if (!playerRef.current) return
      const current = playerRef.current.getCurrentTime()
      const total = playerRef.current.getDuration()
      const pct = Math.round((current / total) * 100)
      await updateProgress(session.id, pct, 'in_progress')
    }, 5000)
    return () => clearInterval(interval)
  }, [session.id])

  function handlePlayerStateChange(event: YT.OnStateChangeEvent) {
    // YT.PlayerState.ENDED = 0
    if (event.data === YT.PlayerState.ENDED) {
      updateProgress(session.id, 100, 'in_progress')
      setPhase('quiz')
    }
  }

  async function submitQuiz() {
    const result = await submitQuizAnswers(session.id, quizAnswers)
    setScoreResult(result)
    setPhase('result')
    
    // If score ≥ 70%, mark lesson completed (green)
    if (result.score_pct >= 70) {
      await updateProgress(session.id, 100, 'completed')
    }
  }

  return (
    <div>
      {/* Lesson header */}
      <div style={{ borderLeft: `3px solid ${session.color_code}`, paddingLeft: 12 }}>
        <div className="text-xs text-gray-500">{session.subject}</div>
        <div className="text-sm font-medium">{session.lesson_title}</div>
        <div className="text-xs text-gray-400">{session.duration_minutes} min · {session.session_type}</div>
      </div>

      {/* VIDEO PHASE */}
      {phase === 'video' && (
        <div className="mt-3 rounded-lg overflow-hidden">
          <div id="yt-player" />
        </div>
      )}

      {/* QUIZ PHASE */}
      {phase === 'quiz' && (
        <QuizPanel
          sessionId={session.id}
          answers={quizAnswers}
          onChange={setQuizAnswers}
          onSubmit={submitQuiz}
        />
      )}

      {/* RESULT PHASE */}
      {phase === 'result' && scoreResult && (
        <ScoreBanner result={scoreResult} onRetry={() => setPhase('quiz')} onNext={...} />
      )}
    </div>
  )
}
```

### 6. ScoreBanner.tsx — EMOJI FEEDBACK

```tsx
// Render the score result from the Python points engine:

const TIER_STYLES = {
  excellent: { bg: "bg-green-50", border: "border-green-500", textH: "text-green-900", textP: "text-green-700" },
  good:      { bg: "bg-lime-50",  border: "border-lime-500",  textH: "text-lime-900",  textP: "text-lime-700" },
  warning:   { bg: "bg-amber-50", border: "border-amber-500", textH: "text-amber-900", textP: "text-amber-700" },
  retry:     { bg: "bg-red-50",   border: "border-red-500",   textH: "text-red-900",   textP: "text-red-700" },
}

export function ScoreBanner({ result, onRetry, onNext }) {
  const s = TIER_STYLES[result.tier]
  return (
    <div className={`mt-3 p-4 rounded-xl border flex items-center gap-4 ${s.bg} ${s.border}`}>
      <span className="text-3xl">{result.emoji}</span>
      <div className="flex-1">
        <div className={`font-medium text-sm ${s.textH}`}>{result.title}</div>
        <div className={`text-xs mt-0.5 ${s.textP}`}>{result.message}</div>
        <div className={`text-xs mt-1 font-medium ${s.textH}`}>
          Score: {Math.round(result.score_pct)}% · +{result.points} pts
        </div>
      </div>
      {result.tier === 'retry' || result.tier === 'warning' ? (
        <button onClick={onRetry} className="text-xs px-3 py-1.5 rounded-lg border">Try again</button>
      ) : (
        <button onClick={onNext} className="text-xs px-3 py-1.5 rounded-lg border">Next lesson →</button>
      )}
    </div>
  )
}
```

### 7. QuizPanel.tsx

```tsx
// Fetch quiz questions from: GET /api/quiz/{session_id}/questions
// Each question: { id, question_text, options: string[], correct_answer: string }
// Render 1 question at a time (or all 5 — your choice)
// On submit: POST /api/quiz/{session_id}/submit with answers array
// Show which answers were right/wrong after submission (green/red highlight)
```

---

## SCORE LOGIC SUMMARY (for frontend display)

```
Score ≥ 70%  → tier: "excellent" → 🎉 green  → lesson STATUS = COMPLETED (green dot)
Score 55–69% → tier: "good"      → 👍 lime   → lesson partially done, can proceed
Score 25–54% → tier: "warning"   → 🤔 orange → lesson NOT completed, show retry
Score < 25%  → tier: "retry"     → 😟 red    → lesson NOT completed, re-watch video
```

**Completion rule**: A lesson only turns **GREEN** (completed) when score ≥ 70%.  
Until then, the dot stays orange (attempted) or blue (in progress).

---

## VIDEO SPLIT LOGIC

When the YouTube video is longer than 45 minutes (2700 seconds):

```python
# In your study plan generation logic (Python)
def split_video_sessions(lesson_title, video_url, video_duration_sec, subject, date):
    sessions = []
    start = 0
    day_offset = 0
    while start < video_duration_sec:
        end = min(start + 2700, video_duration_sec)  # 45min chunks
        sessions.append(StudySession(
            lesson_title=f"{lesson_title} — Part {len(sessions)+1}",
            video_url=video_url,
            video_start_seconds=start,
            video_end_seconds=end,
            scheduled_date=date + timedelta(days=day_offset),
            subject=subject,
        ))
        start = end
        day_offset += 1  # next part on next available day
    return sessions
```

---

## FILTER BAR LOGIC

```tsx
const FILTERS = [
  { key: 'all',          label: 'All' },
  { key: 'completed',    label: 'Completed' },
  { key: 'in_progress',  label: 'In Progress' },
  { key: 'not_started',  label: 'Not Started' },
  { key: 'exam_prep',    label: 'Exam Prep' },
  { key: 'national_exam',label: 'National Exam' },
  { key: 'school_exam',  label: 'School Exam' },
]

// Filter sessions array before rendering LessonRows:
const filtered = sessions.filter(s => {
  if (activeFilter === 'all') return true
  if (activeFilter === 'completed') return s.status === 'completed'
  if (activeFilter === 'in_progress') return s.status === 'in_progress'
  if (activeFilter === 'not_started') return s.status === 'not_started'
  return s.session_type === activeFilter
})
```

---

## POINTS DISPLAY (header/sidebar widget)

```tsx
// Show student's current points in the page header or sidebar:
// Level badge: "Level 3"
// Points bar: 247 / 300 pts to next level
// Streak: 🔥 5 days

// Fetch from: GET /api/student/{student_id}/stats
// Update optimistically after each quiz submission
```

---

## VISUAL DESIGN RULES

Follow exactly (Tailwind classes):

- **Subject colors**: each subject gets its own color (see SUBJECT_COLORS above)
- **Completed lesson blocks**: always `bg-green-100 text-green-900` with ✓ checkmark
- **Status dots**: green=completed, blue=in_progress, orange=quiz_failed, gray=not_started
- **Score pills**: `bg-green-50 text-green-800` (≥70), `bg-amber-50 text-amber-800` (25–69), `bg-red-50 text-red-800` (<25)
- **Progress bar**: green fill, shows completed/total sessions ratio per day
- **Borders**: use 1px borders, `border-gray-200`, rounded-xl for cards
- **Font**: keep existing project font; use `font-medium` for titles, `text-xs text-gray-500` for meta

---

## FILE STRUCTURE TO CREATE/MODIFY

```
src/
  pages/
    ToolsPage.tsx          ← main page (create or extend existing)
  components/
    calendar/
      CalendarHeader.tsx
      WeekGrid.tsx
      DayPanel.tsx
      LessonRow.tsx
      ActiveLesson.tsx
      ScoreBanner.tsx
      QuizPanel.tsx
      FilterBar.tsx
  hooks/
    useStudySessions.ts    ← React Query hook
    useYouTubePlayer.ts    ← YT IFrame API wrapper
  types/
    study.ts               ← Session, Quiz, ScoreResult types

backend/
  services/
    points_engine.py       ← (as above)
  routers/
    sessions.py            ← CRUD endpoints
    quiz.py                ← submit + score endpoints
  models/
    study_session.py
    quiz_attempt.py
    student_points.py
```

---

## EXACT IMPLEMENTATION ORDER FOR CURSOR

Ask Cursor to implement in this order:

1. **Database models** — create StudySession, QuizAttempt, StudentPoints tables
2. **points_engine.py** — implement evaluate_score() and award_points() exactly as above
3. **API endpoints** — sessions CRUD + quiz submit + stats
4. **useStudySessions hook** — React Query fetching + mutations
5. **WeekGrid** — calendar rendering with colored blocks
6. **DayPanel + LessonRow** — day detail list with status dots
7. **ActiveLesson** — YouTube player + phase state machine (video → quiz → result)
8. **QuizPanel** — question rendering + answer selection
9. **ScoreBanner** — emoji/tier display with retry/next actions
10. **FilterBar** — chip filter connected to sessions list
11. **Points widget** — level/streak display in header

---

## SAMPLE QUIZ QUESTION FORMAT (backend should generate these via AI or store them)

```json
{
  "session_id": "uuid",
  "questions": [
    {
      "id": "q1",
      "question_text": "What is the slope of the line y = 3x + 2?",
      "options": ["2", "3", "5", "1"],
      "correct_answer": "3",
      "points": 10
    }
  ]
}
```

Generate questions using Claude API in Python:
```python
import anthropic

def generate_quiz(lesson_title: str, subject: str, language: str) -> list[dict]:
    client = anthropic.Anthropic()
    prompt = f"""
    Generate 5 multiple-choice questions for a student studying:
    Subject: {subject}
    Lesson: {lesson_title}
    Language: {language}
    
    Return ONLY valid JSON array. Each item: 
    {{id, question_text, options (array of 4), correct_answer, points: 10}}
    No markdown, no explanation.
    """
    message = client.messages.create(
        model="claude-opus-4-5",
        max_tokens=1024,
        messages=[{"role": "user", "content": prompt}]
    )
    return json.loads(message.content[0].text)
```

---

## DONE CRITERIA

The implementation is complete when:

- [ ] Weekly calendar renders study sessions as colored blocks
- [ ] Clicking a session opens the day panel with lesson list  
- [ ] Clicking a lesson starts the YouTube video in the panel
- [ ] Video progress saves every 5 seconds to the database
- [ ] When video ends, quiz appears automatically
- [ ] Submitting quiz calls Python points engine and returns score
- [ ] ScoreBanner shows correct emoji and color tier:
      - ≥70%: 🎉 green → lesson turns GREEN (completed)
      - 55–69%: 👍 lime → can proceed
      - 25–54%: 🤔 orange → retry prompt
      - <25%: 😟 red → re-watch video
- [ ] Filter chips correctly filter the lesson list
- [ ] Points and streak update after each quiz
- [ ] Long videos (>45min) are split into separate day sessions
