# DIRASSA AI — BAC PC MASTER SPECIFICATION
## Full-Stack SaaS · Physique-Chimie Terminale · Moroccan Bac Prep
### Version 1.0 — June 2026

---

## ROLE & IDENTITY

You are a Senior Full-Stack Software Architect building **Dirassa AI** — a production-ready SaaS
platform exclusively for Moroccan **Terminale Bac Physique-Chimie** students preparing for the
national exam. The platform is in French (UI default), with Arabic RTL and English support.

**Stack**: Laravel 13 + PHP 8.3 · Inertia.js · React 18 · Tailwind CSS v3 · MySQL 8.

---

## SECTION 1 — PRODUCT SCOPE

### Target User
- Age: 17–18 years (Terminale Bac)
- Track: **BAC_PC** (Physique-Chimie) exclusively
- Language: French default, Arabic secondary, English optional
- Devices: Desktop (primary), Mobile (responsive)

### Core Value Proposition
> "Watch AI-selected Moroccan Bac PC lessons on YouTube (no ads), solve generated exercises
> personalized to your documents and chapters, get instant AI explanations, and track your
> progress with an adaptive study plan."

### Features (MVP)
1. **Course library** — Bac PC chapters organized by subject, filtered by `BAC_PC` level.
2. **Smart YouTube selection** — Auto-finds the best educational video per chapter (no ads via
   `youtube-nocookie.com/embed/`), scored by duration, views, language, recency.
3. **Exercise flow** — Attempt exercises, get corrections, earn points. Wrong zero-score answers
   trigger remediation course suggestions.
4. **AI homework helper** — Ask any Bac PC question, get a detailed AI answer (BluesMind API).
5. **Exam archive** — Past Bac PC national exams, organized by year, viewable/downloadable.
6. **Document upload & AI generation** — Upload PDF fiches/résumés, AI generates custom exercises
   from document content + chapter context.
7. **Study plan** — Weekly adaptive plan with daily tasks.
8. **Leaderboard** — City-based and national ranking by points.
9. **Notifications** — Study reminders, exercise results, AI generation completion.
10. **Payments** — Free / Pro / Family tiers (Stripe integration placeholder).

---

## SECTION 2 — DATABASE SCHEMA (BAC PC PIVOT)

### Enum: BAC Tracks
All `level` columns across `students`, `courses`, and `exams` use:
```php
['BAC_PC'] // Only BAC_PC in this platform pivot
// 'ALL' is allowed on courses/subjects for shared content (Français, Arabe, Philo)
```

### Table: students (updated)
```php
$table->enum('level', ['BAC_PC'])->default('BAC_PC');
$table->string('city', 100)->nullable();
$table->string('school', 150)->nullable();
```

### Table: subjects (updated)
```php
$table->json('tracks')->nullable(); // null = shared; ["BAC_PC"] = PC only
```
Subjects seeded for BAC_PC:
- Physique (tracks: ["BAC_PC"])
- Chimie (tracks: ["BAC_PC"])
- Mathématiques (tracks: ["BAC_PC"])
- SVT — notions (tracks: ["BAC_PC"])
- Français (tracks: null — shared)
- Arabe / العربية (tracks: null — shared)
- Anglais (tracks: null — shared)
- Philosophie (tracks: null — shared)

### Table: courses (updated)
```php
$table->enum('level', ['BAC_PC', 'ALL'])->default('BAC_PC');
$table->json('youtube_metadata')->nullable();
// youtube_metadata stores: id, title, channel, thumbnail, duration_minutes, view_count,
//                          published_at, youtube_url, embed_url, score, fetched_at
```

### Table: exams (updated)
```php
$table->enum('level', ['BAC_PC'])->default('BAC_PC');
$table->string('session', 20)->nullable(); // 'normale', 'rattrapage'
$table->year('year')->nullable();
$table->string('file_path')->nullable(); // stored exam PDF path
```

### Table: student_documents (new)
```php
Schema::create('student_documents', function (Blueprint $table) {
    $table->id();
    $table->foreignId('student_id')->constrained()->cascadeOnDelete();
    $table->foreignId('course_id')->nullable()->constrained()->nullOnDelete();
    $table->string('original_name');
    $table->string('stored_path');
    $table->enum('type', ['cours', 'exercice', 'résumé', 'annale']);
    $table->unsignedBigInteger('size_bytes');
    $table->timestamps();
});
```

---

## SECTION 3 — BACKEND ARCHITECTURE

### Directory Structure (relevant paths)
```
app/
  Http/
    Controllers/
      Api/
        CourseController.php
        ExerciseController.php
        DocumentController.php
        DashboardController.php
        HomeworkController.php
        ExamController.php
        LeaderboardController.php
    Requests/
      Auth/
        RegisterRequest.php
        LoginRequest.php
      GenerateExerciseRequest.php
  Models/
    User.php · Student.php · Subject.php · Course.php
    Exercise.php · StudentResult.php · StudyPlan.php
    HomeworkQuestion.php · Exam.php · StudentPoint.php
    StudentDocument.php (new)
  Rules/
    AllowedEmailDomain.php
  Services/
    BluesMindService.php
    GoogleAiService.php
    YouTubeService.php (new)
  Traits/
    ApiResponse.php (new)
routes/
  web.php      (Inertia page routes)
  api.php      (JSON API routes — create if missing)
```

### Trait: ApiResponse
```php
trait ApiResponse {
    protected function success($data = null, string $message = 'OK', int $status = 200): JsonResponse {
        return response()->json(['success' => true, 'message' => $message, 'data' => $data], $status);
    }
    protected function error(string $message, int $status = 422, $errors = null): JsonResponse {
        return response()->json(['success' => false, 'message' => $message, 'errors' => $errors], $status);
    }
}
```

### Service: YouTubeService
- `findBestVideo(title, subject, track): ?array`
- Builds Moroccan-Bac-specific search query
- Fetches 10 candidates → filters by duration (≤25 min) → scores by views/recency/language
- Returns best-scored video with full metadata
- All embeds use `youtube-nocookie.com/embed/{id}` (reduces ad exposure)

### Service: BluesMindService
- `ask(prompt, studentId): HomeworkQuestion` — saves to `homework_questions`
- `askRaw(prompt): string` — returns raw JSON string for AI exercise generation

### CourseController@show
- If `youtube_link` is null or `updated_at` is >30 days old, calls `YouTubeService::findBestVideo()`
- Updates course `youtube_link`, `thumbnail_url`, `duration_minutes`, `youtube_metadata`

### ExerciseController@submit
- If `is_correct = false AND points_earned = 0`, queries 2 remediation courses from same subject
- Returns `remediation_courses` array in response

### ExerciseController@generate
- Accepts `course_id`, `type` (quiz/problem), `difficulty`, `count`
- Reads uploaded PDF text via `pdftotext` (graceful fallback to course context only)
- Calls `BluesMindService::askRaw()` with strict JSON prompt
- Saves returned exercises to DB
- Returns saved exercises

### DocumentController
- `upload`: PDF only, max 5MB, stored in `storage/app/private/documents/{student_id}/`
- `index`: Returns student's documents filtered by `course_id`
- `destroy`: Owner-only delete (file + record)

---

## SECTION 4 — API ROUTES (routes/api.php)

```php
Route::middleware(['auth:sanctum'])->group(function () {
    // Dashboard
    Route::get('/dashboard/stats', [DashboardController::class, 'stats']);

    // Courses
    Route::get('/courses', [CourseController::class, 'index']);
    Route::get('/courses/{course}', [CourseController::class, 'show']);

    // Exercises
    Route::get('/exercises/{exercise}', [ExerciseController::class, 'show']);
    Route::post('/exercises/{exercise}/submit', [ExerciseController::class, 'submit']);
    Route::post('/exercises/generate', [ExerciseController::class, 'generate']);

    // Documents
    Route::post('/documents/upload', [DocumentController::class, 'upload']);
    Route::get('/documents', [DocumentController::class, 'index']);
    Route::delete('/documents/{id}', [DocumentController::class, 'destroy']);

    // Homework
    Route::post('/homework', [HomeworkController::class, 'store']);
    Route::get('/homework', [HomeworkController::class, 'index']);

    // Exams
    Route::get('/exams', [ExamController::class, 'index']);
    Route::get('/exams/{exam}', [ExamController::class, 'show']);

    // Leaderboard
    Route::get('/leaderboard', [LeaderboardController::class, 'index']);
});
```

---

## SECTION 5 — INERTIA WEB ROUTES (routes/web.php)

```php
// Public
Route::get('/', [LandingController::class, 'index'])->name('landing');
Route::get('/pricing', [LandingController::class, 'pricing'])->name('pricing');

// Auth (Breeze)
Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisteredUserController::class, 'create']);
    Route::post('/register', [RegisteredUserController::class, 'store']);
    Route::get('/login', [AuthenticatedSessionController::class, 'create']);
    Route::post('/login', [AuthenticatedSessionController::class, 'store']);
});

// App (authenticated)
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', [DashboardPageController::class, 'index'])->name('dashboard');
    Route::get('/courses', [CoursesPageController::class, 'index'])->name('courses.index');
    Route::get('/courses/{course}', [CoursesPageController::class, 'show'])->name('courses.show');
    Route::get('/exercises', [ExercisesPageController::class, 'index'])->name('exercises.index');
    Route::get('/homework', [HomeworkPageController::class, 'index'])->name('homework.index');
    Route::get('/exams', [ExamsPageController::class, 'index'])->name('exams.index');
    Route::get('/leaderboard', [LeaderboardPageController::class, 'index'])->name('leaderboard.index');
    Route::get('/settings', [SettingsPageController::class, 'index'])->name('settings.index');
    Route::get('/notifications', [NotificationsPageController::class, 'index'])->name('notifications.index');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Payment (authenticated)
Route::middleware('auth')->prefix('billing')->group(function () {
    Route::get('/', [BillingController::class, 'index'])->name('billing.index');
    Route::post('/subscribe', [BillingController::class, 'subscribe'])->name('billing.subscribe');
    Route::get('/success', [BillingController::class, 'success'])->name('billing.success');
});
```

---

## SECTION 6 — FRONTEND PAGE STRUCTURE

```
resources/js/
  Pages/
    Landing/
      Index.jsx           ← cinematic hero + features + pricing + FAQ
    Auth/
      Login.jsx           ← dark glass form
      Register.jsx        ← 3-step: account → Bac PC confirm → profile
    Dashboard/
      Index.jsx           ← progress, today's plan, recent results, stats
    Courses/
      Index.jsx           ← PC chapter grid, search, subject filter
      Show.jsx            ← video + metadata + exercises + AI generation
    Exercises/
      Index.jsx           ← exercise list for a course
      Show.jsx            ← answer flow with correction + remediation
    Homework/
      Index.jsx           ← question form + history list
    Exams/
      Index.jsx           ← archive grid (year/session)
      Show.jsx            ← exam viewer / PDF download
    Leaderboard/
      Index.jsx           ← top 3 podium + table + filters
    Settings/
      Index.jsx           ← profile form + language + password + subscription
    Notifications/
      Index.jsx           ← list of system/study notifications
    Billing/
      Index.jsx           ← pricing tiers (Free / Pro / Family)
      Success.jsx         ← thank you + redirect
  Components/
    UI/
      Button.jsx          ← variants: primary/ghost/teal/danger, sizes: sm/md/lg
      Input.jsx           ← dark fill, amber focus, error state
      Badge.jsx           ← difficulty/subject/level/points/rank
      Card.jsx            ← base card with glass variant
      Modal.jsx           ← accessible dialog
      Tabs.jsx            ← tab bar component
      MetricCard.jsx      ← stat card with icon + trend
      Spinner.jsx         ← loading indicator
      Toast.jsx           ← notification toasts
    Layout/
      AppLayout.jsx       ← sidebar + topbar + content slot
      Sidebar.jsx         ← 240px nav, logo, items, user footer
      Topbar.jsx          ← breadcrumb + notifications + user menu
      NotificationBell.jsx
    Courses/
      CourseCard.jsx      ← thumbnail, subject badge, duration, hover CTA
      VideoPlayer.jsx     ← iframe embed (youtube-nocookie) + metadata
      VideoMeta.jsx       ← channel, views, duration, source badge
    Exercises/
      ExerciseCard.jsx    ← question display with options or textarea
      ExerciseResult.jsx  ← correct/wrong + explanation
      RemediationSuggestion.jsx ← amber-bordered course suggestions
      GenerateExercisePanel.jsx ← collapsible AI generation panel
      DocumentUploader.jsx ← PDF upload list per course
    Homework/
      HomeworkForm.jsx    ← subject selector + textarea + submit
      HomeworkHistory.jsx ← past questions + AI responses
    Exams/
      ExamCard.jsx        ← year/session badge + download link
    Leaderboard/
      Podium.jsx          ← top 3 gold/silver/bronze display
      RankTable.jsx       ← scrollable rank list, highlight current user
    Dashboard/
      ProgressRing.jsx    ← circular progress for each subject
      StudyPlanWidget.jsx ← today's tasks checklist
      RecentResults.jsx   ← last 5 exercise results
```

---

## SECTION 7 — UI DESIGN SYSTEM

### Colors
| Token | Value |
|-------|-------|
| Background | `#0A0A0F` |
| Surface | `#111118` |
| Card | `#16161F` |
| Border | `rgba(255,255,255,0.06)` |
| Accent Amber | `#F5A623` |
| Accent Teal | `#00D4AA` |
| Accent Violet | `#7C6AF7` |
| Text Primary | `#F0EEE8` |
| Text Muted | `#6B6B7A` |
| Subject Physique | `#7C6AF7` |
| Subject Chimie | `#00D4AA` |
| Subject Math | `#F5A623` |
| Subject SVT | `#22C55E` |
| Status Correct | `#22C55E` |
| Status Wrong | `#EF4444` |

### Typography
| Style | Font | Size | Weight |
|-------|------|------|--------|
| Hero | Clash Display | 64px | 700 |
| H1 | Clash Display | 48px | 600 |
| H2 | Clash Display | 36px | 600 |
| H3 | Clash Display | 24px | 500 |
| Body | IBM Plex Sans Arabic | 16px | 400 |
| Label | IBM Plex Sans Arabic | 14px | 600 |
| Mono | IBM Plex Mono | 13px | 400 |

### Effects
- **Glass card**: `backdrop-filter: blur(20px)`, `background: rgba(255,255,255,0.03)`, `border: 1px solid rgba(255,255,255,0.06)`
- **Amber glow**: `box-shadow: 0 0 80px rgba(245,166,35,0.2)`
- **Liquid glass** (landing): `::before` gradient border mask trick (already in `app.css`)

### Motion Rules
```js
// Page enter
const pageVariants = {
  hidden: { opacity: 0, y: 20 },
  visible: { opacity: 1, y: 0, transition: { duration: 0.4, ease: [0.22, 1, 0.36, 1] } }
};
// Card stagger
const containerVariants = {
  hidden: {},
  visible: { transition: { staggerChildren: 0.08 } }
};
// Scale in (for remediation, modals)
const scaleIn = {
  hidden: { scale: 0.95, opacity: 0 },
  visible: { scale: 1, opacity: 1, transition: { duration: 0.3 } }
};
```

---

## SECTION 8 — PAGE FLOWS

### Flow 1: Landing → Signup → Dashboard
```
Landing (hero CTA "Commencer gratuitement")
  → /register (Step 1: Email + Password)
  → /register (Step 2: Confirm BAC_PC track, city, school)
  → /register (Step 3: Full name, avatar optional)
  → Email verification
  → /dashboard
```

### Flow 2: Student watches a course
```
/courses (grid of BAC_PC chapters)
  → /courses/{id} (auto-fetch YouTube best video if stale)
  → Student watches youtube-nocookie embed
  → Student clicks "Commencer les exercices"
  → /exercises/?course_id={id}
  → Attempt → Submit
    → Wrong (0 pts): Show explanation + RemediationSuggestion
    → Correct: Show explanation + points earned banner
```

### Flow 3: Document upload → AI exercise generation
```
/courses/{id} (Course Detail page)
  → "✨ Générer des exercices" panel opens
  → Section: Upload PDF fiches de cours
  → Options: Type (QCM / Problème), Difficulty, Count
  → Click "Générer avec l'IA"
  → POST /api/exercises/generate
  → BluesMind AI returns JSON exercises
  → Exercises saved + displayed below panel
```

### Flow 4: AI Homework
```
/homework
  → Select subject (Physique / Chimie / Math...)
  → Type question in French or Arabic
  → Submit → POST /api/homework
  → Streaming response (or polled) from BluesMind
  → Answer appears in history panel with subject badge
```

### Flow 5: Exam archive
```
/exams
  → Filter by year / session (Normale / Rattrapage)
  → Click exam card → /exams/{id}
  → View PDF inline (or download)
  → "Générer des exercices inspirés de cet exam" button
    → Calls ExerciseController@generate with exam context
```

---

## SECTION 9 — SECURITY & PERFORMANCE NOTES

1. **API keys** live exclusively in `.env` and are never committed. `.env.example` has placeholders.
2. **YouTube embeds** use `youtube-nocookie.com/embed/{id}` — this reduces third-party cookies and
   reduces (but cannot fully eliminate) ad exposure, which is the best compliant approach.
3. **PDF storage** uses `storage/app/private/` — never publicly accessible. Served via signed URLs.
4. **Document ownership**: `DocumentController@destroy` checks `student_id === auth()->user()->student->id`.
5. **Rate limiting**: Auth routes use Laravel's built-in throttle. API routes get `throttle:60,1`.
6. **AI prompt injection**: All user content is sanitized and clearly separated from system prompt
   with explicit delimiters before sending to BluesMind.

---

## SECTION 10 — BUILD ORDER

Apply in this sequence. Mark `Done [N]` before proceeding:

1. `Done [1]` — Update level enums in migrations (students, courses, exams) to BAC_PC focus
2. `Done [2]` — Add `tracks` to subjects, `youtube_metadata` + `duration_minutes` to courses, create `student_documents`
3. `Done [3]` — Update/create Eloquent models (StudentDocument, Subject casts, Course casts)
4. `Done [4]` — Update SubjectSeeder with BAC_PC subjects + seed structure
5. `Done [5]` — Create `app/Traits/ApiResponse.php` + `routes/api.php`
6. `Done [6]` — Create `app/Services/YouTubeService.php`
7. `Done [7]` — Create `app/Http/Controllers/Api/CourseController.php` (index + show with YouTube)
8. `Done [8]` — Create `app/Http/Controllers/Api/ExerciseController.php` (submit + generate + remediation)
9. `Done [9]` — Create `app/Http/Controllers/Api/DocumentController.php`
10. `Done [10]` — Update `BluesMindService` with `askRaw()`
11. `Done [11]` — Create `GenerateExerciseRequest.php`
12. `Done [12]` — Build AppLayout + Sidebar + Topbar components
13. `Done [13]` — Build shared UI components (Button, Input, Badge, Card, Modal, MetricCard)
14. `Done [14]` — Build Dashboard page
15. `Done [15]` — Build Courses pages (Index + Show with video, metadata, exercises, generation panel)
16. `Done [16]` — Build Exercise flow (Show + RemediationSuggestion)
17. `Done [17]` — Build Homework page
18. `Done [18]` — Build Exams archive page
19. `Done [19]` — Build Leaderboard page
20. `Done [20]` — Build Settings + Notifications + Billing pages
21. `Done [21]` — Update Register.jsx to BAC_PC 3-step flow
22. `Done [22]` — Run PHP syntax check + migration dry-run + frontend build + lint

---

*End of Dirassa AI — Bac PC Master Specification v1.0*
