# CURSOR PROMPT — STUDY PLANNER FEATURE
## BAC SVT · Timetable → Course List → YouTube Player → 30-Min Timer
## Paste this entire block into Cursor Chat

---

## WHAT WE ARE BUILDING

A **Study Planner module** inside the existing Dirassa AI project.
The student opens the planner, picks a day from their weekly timetable,
sees the list of lessons for that day's subjects, clicks a lesson,
watches the best YouTube video for that lesson (max 45 min shown),
and the app enforces a strict 30-min study → 10-min break rhythm.

Do NOT touch any other part of the app. Work only inside:
- `resources/js/Pages/Planner/`
- `resources/js/Components/Planner/`
- `app/Http/Controllers/Api/PlannerController.php`
- `app/Services/YouTubeService.php` (extend if needed)
- `routes/api.php` (add planner routes only)
- `database/migrations/` (only if new table needed)

---

## STEP 1 — THE WEEKLY TIMETABLE DATA

The student's timetable is fixed (BAC SVT Terminale, Casablanca, Morocco).
Hardcode this timetable as a JSON constant in
`resources/js/data/timetable.js` — no database needed for this.

```js
// resources/js/data/timetable.js

export const TIMETABLE = {
  lundi: [
    { slot: '8h00–10h00',   subject: 'SVT',              label: 'Sciences de la Vie',     color: 'teal' },
    { slot: '10h15–12h15',  subject: 'Physique-Chimie',  label: 'Physique-Chimie',        color: 'orange' },
    { slot: '14h00–15h00',  subject: 'Langue Arabe',     label: 'Langue Arabe',           color: 'pink' },
    { slot: '15h00–16h00',  subject: 'Histoire-Géo',     label: 'Hist-Géo / Éd. Islam.',  color: 'red' },
  ],
  mardi: [
    { slot: '8h00–10h00',   subject: 'Mathématiques',    label: 'Mathématiques',          color: 'blue' },
    { slot: '10h15–12h15',  subject: 'Français',         label: 'Langue Française',       color: 'amber' },
    { slot: '14h00–16h00',  subject: 'SVT',              label: 'TP SVT (Labo)',          color: 'teal' },
  ],
  mercredi: [
    { slot: '8h00–10h00',   subject: 'Physique-Chimie',  label: 'Physique-Chimie',        color: 'orange' },
    { slot: '10h15–12h15',  subject: 'Mathématiques',    label: 'Mathématiques',          color: 'blue' },
    { slot: '14h00–15h00',  subject: 'Philosophie',      label: 'Philosophie',            color: 'violet' },
    { slot: '15h00–16h00',  subject: 'Éducation Physique', label: 'Éducation Physique',   color: 'green' },
  ],
  jeudi: [
    { slot: '8h00–10h00',   subject: 'Langue Arabe',     label: 'Langue Arabe',           color: 'pink' },
    { slot: '10h15–11h15',  subject: 'Physique-Chimie',  label: 'Physique-Chimie',        color: 'orange' },
    { slot: '11h15–12h15',  subject: 'Philosophie',      label: 'Philosophie',            color: 'violet' },
    { slot: '15h00–16h00',  subject: 'Mathématiques',    label: 'Mathématiques',          color: 'blue' },
  ],
  vendredi: [
    { slot: '8h00–10h00',   subject: 'SVT',              label: 'Sciences de la Terre',   color: 'teal' },
    { slot: '10h15–12h15',  subject: 'Anglais',          label: 'Langue Anglaise',        color: 'amber' },
  ],
};

export const DAYS_FR = ['lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi'];

export const SUBJECT_COLORS = {
  teal:   { bg: '#E1F5EE', text: '#0F6E56', dark: '#00D4AA' },
  blue:   { bg: '#E6F1FB', text: '#185FA5', dark: '#378ADD' },
  orange: { bg: '#FAECE7', text: '#993C1D', dark: '#D85A30' },
  amber:  { bg: '#FAEEDA', text: '#854F0B', dark: '#EF9F27' },
  pink:   { bg: '#FBEAF0', text: '#993556', dark: '#D4537E' },
  violet: { bg: '#EEEDFE', text: '#534AB7', dark: '#7C6AF7' },
  green:  { bg: '#EAF3DE', text: '#3B6D11', dark: '#22C55E' },
  red:    { bg: '#FCEBEB', text: '#A32D2D', dark: '#E24B4A' },
};
```

---

## STEP 2 — THE COURSE LIBRARY (lessons per subject)

Create `resources/js/data/lessons.js` — all BAC SVT Terminale lessons
organized by subject. These are the clickable lesson titles in the planner.

```js
// resources/js/data/lessons.js

export const LESSONS = {
  'SVT': [
    { id: 'svt-1',  title: 'La génétique et les lois de Mendel',         chapter: 1 },
    { id: 'svt-2',  title: 'La structure de l\'ADN et la réplication',   chapter: 2 },
    { id: 'svt-3',  title: 'L\'expression des gènes : transcription',    chapter: 3 },
    { id: 'svt-4',  title: 'L\'expression des gènes : traduction',       chapter: 4 },
    { id: 'svt-5',  title: 'Les mutations génétiques',                   chapter: 5 },
    { id: 'svt-6',  title: 'Le système nerveux et l\'influx nerveux',    chapter: 6 },
    { id: 'svt-7',  title: 'Les récepteurs sensoriels',                  chapter: 7 },
    { id: 'svt-8',  title: 'L\'intégration nerveuse et le cerveau',      chapter: 8 },
    { id: 'svt-9',  title: 'Le système endocrinien',                     chapter: 9 },
    { id: 'svt-10', title: 'L\'immunologie et les défenses de l\'organisme', chapter: 10 },
    { id: 'svt-11', title: 'La tectonique des plaques',                  chapter: 11 },
    { id: 'svt-12', title: 'Les séismes et volcans',                     chapter: 12 },
    { id: 'svt-13', title: 'Les roches et la lithosphère',               chapter: 13 },
    { id: 'svt-14', title: 'Les écosystèmes et la biosphère',            chapter: 14 },
    { id: 'svt-15', title: 'La photosynthèse et la respiration',         chapter: 15 },
  ],
  'Physique-Chimie': [
    { id: 'pc-1',  title: 'Les ondes mécaniques',                        chapter: 1 },
    { id: 'pc-2',  title: 'Les ondes lumineuses et la diffraction',      chapter: 2 },
    { id: 'pc-3',  title: 'La radioactivité et la décroissance',         chapter: 3 },
    { id: 'pc-4',  title: 'La mécanique de Newton — les forces',         chapter: 4 },
    { id: 'pc-5',  title: 'Le mouvement et l\'énergie cinétique',        chapter: 5 },
    { id: 'pc-6',  title: 'Les transformations chimiques en solution',   chapter: 6 },
    { id: 'pc-7',  title: 'Les acides, bases et pH',                     chapter: 7 },
    { id: 'pc-8',  title: 'L\'oxydoréduction',                          chapter: 8 },
    { id: 'pc-9',  title: 'La cinétique chimique',                       chapter: 9 },
    { id: 'pc-10', title: 'Les piles et l\'électrolyse',                 chapter: 10 },
  ],
  'Mathématiques': [
    { id: 'math-1',  title: 'Les limites et la continuité',              chapter: 1 },
    { id: 'math-2',  title: 'La dérivation et les fonctions dérivées',   chapter: 2 },
    { id: 'math-3',  title: 'L\'étude des fonctions',                    chapter: 3 },
    { id: 'math-4',  title: 'L\'intégration et les aires',               chapter: 4 },
    { id: 'math-5',  title: 'Les suites numériques',                     chapter: 5 },
    { id: 'math-6',  title: 'Les nombres complexes',                     chapter: 6 },
    { id: 'math-7',  title: 'La géométrie dans l\'espace',               chapter: 7 },
    { id: 'math-8',  title: 'Les probabilités et statistiques',          chapter: 8 },
    { id: 'math-9',  title: 'Les équations différentielles',             chapter: 9 },
  ],
  'Langue Arabe': [
    { id: 'ar-1', title: 'النصوص الأدبية والقراءة المعمقة',               chapter: 1 },
    { id: 'ar-2', title: 'قواعد اللغة العربية — النحو والصرف',            chapter: 2 },
    { id: 'ar-3', title: 'التعبير الكتابي والإنشاء',                      chapter: 3 },
    { id: 'ar-4', title: 'الفهم والتحليل النصي',                          chapter: 4 },
  ],
  'Français': [
    { id: 'fr-1', title: 'La littérature et l\'analyse de texte',        chapter: 1 },
    { id: 'fr-2', title: 'La dissertation et l\'argumentation',          chapter: 2 },
    { id: 'fr-3', title: 'Le commentaire composé',                       chapter: 3 },
    { id: 'fr-4', title: 'La grammaire et la conjugaison avancée',       chapter: 4 },
  ],
  'Anglais': [
    { id: 'en-1', title: 'Reading comprehension and analysis',           chapter: 1 },
    { id: 'en-2', title: 'Essay writing and argumentation',              chapter: 2 },
    { id: 'en-3', title: 'Grammar — advanced tenses and structures',     chapter: 3 },
  ],
  'Philosophie': [
    { id: 'phi-1', title: 'La conscience et l\'inconscient',             chapter: 1 },
    { id: 'phi-2', title: 'La liberté et la déterminisme',               chapter: 2 },
    { id: 'phi-3', title: 'La vérité et la connaissance',                chapter: 3 },
    { id: 'phi-4', title: 'L\'État, la justice et le droit',             chapter: 4 },
  ],
  'Histoire-Géo': [
    { id: 'hg-1', title: 'Le monde depuis 1945 — Guerre froide',         chapter: 1 },
    { id: 'hg-2', title: 'Le Maroc dans le monde contemporain',          chapter: 2 },
    { id: 'hg-3', title: 'La mondialisation et ses enjeux',              chapter: 3 },
  ],
};
```

---

## STEP 3 — BACKEND: YOUTUBE SEARCH API ROUTE

Add this to `routes/api.php` (inside the auth:sanctum group):

```php
Route::get('/planner/youtube-search', [PlannerController::class, 'youtubeSearch']);
Route::post('/planner/progress',      [PlannerController::class, 'saveProgress']);
Route::get('/planner/progress',       [PlannerController::class, 'getProgress']);
```

Create `app/Http/Controllers/Api/PlannerController.php`:

```php
<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Auth;
use App\Models\LessonProgress;

class PlannerController extends Controller
{
    use ApiResponse;

    /**
     * Search YouTube for the best video for a lesson.
     * Results cached 24h per lesson ID to save API quota.
     */
    public function youtubeSearch(Request $request): JsonResponse
    {
        $request->validate([
            'lesson_id' => 'required|string|max:20',
            'title'     => 'required|string|max:200',
            'subject'   => 'required|string|max:100',
        ]);

        $cacheKey = 'yt_lesson_' . md5($request->lesson_id);

        $video = Cache::remember($cacheKey, now()->addHours(24), function () use ($request) {
            return $this->findBestYouTubeVideo(
                $request->title,
                $request->subject
            );
        });

        if (!$video) {
            return $this->error('Aucune vidéo trouvée pour ce cours.', 404);
        }

        return $this->success($video);
    }

    /**
     * Save student's lesson progress (which lesson, how far in video, status).
     */
    public function saveProgress(Request $request): JsonResponse
    {
        $request->validate([
            'lesson_id'          => 'required|string|max:20',
            'video_id'           => 'nullable|string|max:20',
            'video_position_sec' => 'nullable|integer|min:0',
            'status'             => 'required|in:not_started,in_progress,completed',
            'minutes_studied'    => 'nullable|integer|min:0',
        ]);

        $studentId = Auth::user()->student->id ?? Auth::id();

        LessonProgress::updateOrCreate(
            [
                'student_id' => $studentId,
                'lesson_id'  => $request->lesson_id,
            ],
            [
                'video_id'           => $request->video_id,
                'video_position_sec' => $request->video_position_sec ?? 0,
                'status'             => $request->status,
                'minutes_studied'    => $request->minutes_studied ?? 0,
                'updated_at'         => now(),
            ]
        );

        return $this->success(null, 'Progression sauvegardée.');
    }

    /**
     * Get all lesson progress for the current student.
     */
    public function getProgress(): JsonResponse
    {
        $studentId = Auth::user()->student->id ?? Auth::id();

        $progress = LessonProgress::where('student_id', $studentId)
            ->get(['lesson_id', 'video_id', 'video_position_sec', 'status', 'minutes_studied'])
            ->keyBy('lesson_id');

        return $this->success($progress);
    }

    // ──────────────────────────────────────────────
    // PRIVATE: YouTube Data API v3 search + scoring
    // ──────────────────────────────────────────────

    private function findBestYouTubeVideo(string $lessonTitle, string $subject): ?array
    {
        $apiKey = config('services.youtube.key');
        $query  = "{$lessonTitle} {$subject} BAC Maroc explication cours";

        // Step 1 — Search (get up to 10 candidates)
        $search = Http::timeout(10)->get('https://www.googleapis.com/youtube/v3/search', [
            'part'              => 'snippet',
            'q'                 => $query,
            'type'              => 'video',
            'relevanceLanguage' => 'fr',
            'regionCode'        => 'MA',
            'maxResults'        => 10,
            'key'               => $apiKey,
        ]);

        if ($search->failed()) return null;

        $ids = collect($search->json('items', []))
            ->pluck('id.videoId')
            ->filter()
            ->implode(',');

        if (empty($ids)) return null;

        // Step 2 — Get full details (duration, view count, likes)
        $details = Http::timeout(10)->get('https://www.googleapis.com/youtube/v3/videos', [
            'part' => 'contentDetails,statistics,snippet',
            'id'   => $ids,
            'key'  => $apiKey,
        ]);

        if ($details->failed()) return null;

        // Step 3 — Get top 3 comments for the best video
        $videos = collect($details->json('items', []))
            ->map(fn($v) => $this->mapVideo($v))
            ->filter(fn($v) => $v['view_count'] >= 1000) // minimum 1k views
            ->sortByDesc(fn($v) => $this->scoreVideo($v))
            ->values();

        $best = $videos->first();
        if (!$best) return null;

        // Step 4 — Fetch top 3 comments
        $best['top_comments'] = $this->fetchTopComments($best['id'], $apiKey);

        return $best;
    }

    private function mapVideo(array $item): array
    {
        $durationMin = $this->parseDurationToMinutes($item['contentDetails']['duration'] ?? 'PT0S');
        $views       = (int) ($item['statistics']['viewCount']    ?? 0);
        $likes       = (int) ($item['statistics']['likeCount']    ?? 0);
        $comments    = (int) ($item['statistics']['commentCount'] ?? 0);
        $id          = $item['id'];

        // If longer than 45 min → cap embed at 2700 seconds
        $cappedAt    = $durationMin > 45 ? 2700 : null;
        $embedBase   = "https://www.youtube-nocookie.com/embed/{$id}?rel=0&modestbranding=1";
        $embedUrl    = $cappedAt ? "{$embedBase}&end={$cappedAt}" : $embedBase;

        return [
            'id'              => $id,
            'title'           => $item['snippet']['title'],
            'channel'         => $item['snippet']['channelTitle'],
            'thumbnail'       => $item['snippet']['thumbnails']['high']['url'] ?? '',
            'duration_min'    => $durationMin,
            'is_capped'       => $durationMin > 45,
            'view_count'      => $views,
            'like_count'      => $likes,
            'comment_count'   => $comments,
            'published_at'    => $item['snippet']['publishedAt'],
            'youtube_url'     => "https://www.youtube.com/watch?v={$id}",
            'embed_url'       => $embedUrl,
            'top_comments'    => [],
        ];
    }

    private function scoreVideo(array $v): float
    {
        // Score = popularity (50%) + engagement (30%) + duration fit (20%)
        $popularity  = log10(max($v['view_count'], 1)) * 0.5;
        $likeRatio   = $v['view_count'] > 0 ? ($v['like_count'] / $v['view_count']) * 100 : 0;
        $engagement  = $likeRatio * 0.3;
        // Best fit: 10–45 min videos get full score; very short or very long get half
        $durationFit = ($v['duration_min'] >= 10 && $v['duration_min'] <= 45) ? 0.2 : 0.1;

        return $popularity + $engagement + $durationFit;
    }

    private function fetchTopComments(string $videoId, string $apiKey): array
    {
        try {
            $resp = Http::timeout(8)->get('https://www.googleapis.com/youtube/v3/commentThreads', [
                'part'       => 'snippet',
                'videoId'    => $videoId,
                'order'      => 'relevance',
                'maxResults' => 3,
                'key'        => $apiKey,
            ]);

            if ($resp->failed()) return [];

            return collect($resp->json('items', []))
                ->map(fn($c) => [
                    'author' => $c['snippet']['topLevelComment']['snippet']['authorDisplayName'] ?? '',
                    'text'   => substr($c['snippet']['topLevelComment']['snippet']['textOriginal'] ?? '', 0, 200),
                    'likes'  => $c['snippet']['topLevelComment']['snippet']['likeCount'] ?? 0,
                ])
                ->toArray();

        } catch (\Exception $e) {
            return [];
        }
    }

    private function parseDurationToMinutes(string $iso8601): int
    {
        preg_match('/PT(?:(\d+)H)?(?:(\d+)M)?(?:(\d+)S)?/', $iso8601, $m);
        $hours   = (int) ($m[1] ?? 0);
        $minutes = (int) ($m[2] ?? 0);
        $seconds = (int) ($m[3] ?? 0);
        return $hours * 60 + $minutes + (int) round($seconds / 60);
    }
}
```

---

## STEP 4 — DATABASE MIGRATION: lesson_progress

Run: `php artisan make:migration create_lesson_progress_table`

```php
// database/migrations/xxxx_create_lesson_progress_table.php

public function up(): void
{
    Schema::create('lesson_progress', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('student_id');
        $table->string('lesson_id', 20);   // e.g. 'svt-1', 'math-3'
        $table->string('video_id', 20)->nullable();
        $table->unsignedInteger('video_position_sec')->default(0);
        $table->enum('status', ['not_started', 'in_progress', 'completed'])->default('not_started');
        $table->unsignedInteger('minutes_studied')->default(0);
        $table->timestamps();

        $table->unique(['student_id', 'lesson_id']);
        $table->index('student_id');
    });
}

public function down(): void
{
    Schema::dropIfExists('lesson_progress');
}
```

Create `app/Models/LessonProgress.php`:

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LessonProgress extends Model
{
    protected $table    = 'lesson_progress';
    protected $fillable = [
        'student_id', 'lesson_id', 'video_id',
        'video_position_sec', 'status', 'minutes_studied',
    ];

    protected $casts = [
        'video_position_sec' => 'integer',
        'minutes_studied'    => 'integer',
    ];
}
```

Then run: `php artisan migrate`

---

## STEP 5 — FRONTEND: MAIN PLANNER PAGE

Create `resources/js/Pages/Planner/Index.jsx`:

```jsx
import { useState, useEffect } from 'react';
import { Head } from '@inertiajs/react';
import AppLayout from '@/Components/Layout/AppLayout';
import DaySelector from '@/Components/Planner/DaySelector';
import SubjectBlock from '@/Components/Planner/SubjectBlock';
import LessonDrawer from '@/Components/Planner/LessonDrawer';
import { TIMETABLE, DAYS_FR } from '@/data/timetable';

export default function PlannerIndex({ auth }) {
    // Auto-select today's day (Mon=0 … Fri=4), default to Monday
    const todayIndex = Math.min(Math.max((new Date().getDay() - 1), 0), 4);
    const [activeDay,    setActiveDay]    = useState(DAYS_FR[todayIndex] || 'lundi');
    const [activeLesson, setActiveLesson] = useState(null);   // { lessonId, title, subject }
    const [progress,     setProgress]     = useState({});     // { [lessonId]: { status, minutes_studied, ... } }

    // Load student progress on mount
    useEffect(() => {
        fetch('/api/planner/progress', {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(r => r.json())
        .then(res => { if (res.success) setProgress(res.data); })
        .catch(() => {});
    }, []);

    const daySubjects = TIMETABLE[activeDay] ?? [];

    function openLesson(lesson) {
        setActiveLesson(lesson);
    }

    function closeLesson() {
        setActiveLesson(null);
    }

    function onProgressUpdate(lessonId, update) {
        setProgress(prev => ({
            ...prev,
            [lessonId]: { ...(prev[lessonId] ?? {}), ...update }
        }));
    }

    return (
        <AppLayout user={auth.user}>
            <Head title="Planificateur d'études" />

            <div className="min-h-screen" style={{ background: '#0A0A0F' }}>
                <div className="max-w-5xl mx-auto px-4 py-8">

                    {/* Header */}
                    <div className="mb-8">
                        <h1 className="text-3xl font-semibold text-white mb-1"
                            style={{ fontFamily: 'Clash Display, sans-serif' }}>
                            Planificateur d'études
                        </h1>
                        <p className="text-sm" style={{ color: '#6B6B7A' }}>
                            BAC SVT · Terminale · Casablanca
                        </p>
                    </div>

                    {/* Day selector */}
                    <DaySelector
                        days={DAYS_FR}
                        activeDay={activeDay}
                        onSelect={setActiveDay}
                    />

                    {/* Subject blocks for selected day */}
                    <div className="mt-6 space-y-4">
                        {daySubjects.length === 0 ? (
                            <div className="text-center py-16" style={{ color: '#6B6B7A' }}>
                                Pas de cours ce jour-là. 🎉 Profite pour réviser !
                            </div>
                        ) : (
                            daySubjects.map((entry, i) => (
                                <SubjectBlock
                                    key={i}
                                    entry={entry}
                                    progress={progress}
                                    onLessonClick={openLesson}
                                />
                            ))
                        )}
                    </div>
                </div>
            </div>

            {/* Lesson drawer — slides in when a lesson is clicked */}
            {activeLesson && (
                <LessonDrawer
                    lesson={activeLesson}
                    progress={progress[activeLesson.lessonId] ?? null}
                    onClose={closeLesson}
                    onProgressUpdate={onProgressUpdate}
                />
            )}
        </AppLayout>
    );
}
```

---

## STEP 6 — DAY SELECTOR COMPONENT

Create `resources/js/Components/Planner/DaySelector.jsx`:

```jsx
const DAY_LABELS = {
    lundi: 'Lundi', mardi: 'Mardi', mercredi: 'Mercredi',
    jeudi: 'Jeudi', vendredi: 'Vendredi',
};

export default function DaySelector({ days, activeDay, onSelect }) {
    return (
        <div className="flex gap-2 flex-wrap">
            {days.map(day => (
                <button
                    key={day}
                    onClick={() => onSelect(day)}
                    className="px-5 py-2 rounded-xl text-sm font-medium transition-all duration-200"
                    style={{
                        background: activeDay === day ? '#F5A623' : 'rgba(255,255,255,0.05)',
                        color:      activeDay === day ? '#0A0A0F'  : '#F0EEE8',
                        border:     activeDay === day ? 'none'     : '1px solid rgba(255,255,255,0.08)',
                        fontFamily: 'IBM Plex Sans Arabic, sans-serif',
                    }}
                >
                    {DAY_LABELS[day]}
                </button>
            ))}
        </div>
    );
}
```

---

## STEP 7 — SUBJECT BLOCK WITH LESSON LIST

Create `resources/js/Components/Planner/SubjectBlock.jsx`:

```jsx
import { useState } from 'react';
import { LESSONS, SUBJECT_COLORS } from '@/data/lessons';
import { SUBJECT_COLORS as SC } from '@/data/timetable';

const STATUS_ICONS = {
    not_started: '○',
    in_progress: '◑',
    completed:   '✓',
};
const STATUS_COLORS = {
    not_started: '#6B6B7A',
    in_progress: '#F5A623',
    completed:   '#22C55E',
};

export default function SubjectBlock({ entry, progress, onLessonClick }) {
    const [open, setOpen] = useState(true);
    const lessons   = LESSONS[entry.subject] ?? [];
    const colorSet  = SC[entry.color] ?? SC.blue;

    return (
        <div
            className="rounded-2xl overflow-hidden"
            style={{
                background: 'rgba(255,255,255,0.03)',
                border: '1px solid rgba(255,255,255,0.06)',
            }}
        >
            {/* Subject header */}
            <button
                onClick={() => setOpen(o => !o)}
                className="w-full flex items-center justify-between px-5 py-4"
                style={{ background: 'transparent' }}
            >
                <div className="flex items-center gap-3">
                    <span
                        className="px-3 py-1 rounded-lg text-xs font-semibold"
                        style={{ background: colorSet.dark + '22', color: colorSet.dark }}
                    >
                        {entry.subject}
                    </span>
                    <span className="text-sm" style={{ color: '#6B6B7A' }}>
                        {entry.slot} · {lessons.length} leçons
                    </span>
                </div>
                <span style={{ color: '#6B6B7A', transform: open ? 'rotate(180deg)' : 'none', transition: 'transform .2s' }}>
                    ▾
                </span>
            </button>

            {/* Lesson list */}
            {open && (
                <div className="px-4 pb-4 space-y-2">
                    {lessons.length === 0 ? (
                        <p className="text-sm px-2" style={{ color: '#6B6B7A' }}>
                            Aucune leçon disponible pour cette matière.
                        </p>
                    ) : (
                        lessons.map(lesson => {
                            const prog   = progress[lesson.id] ?? null;
                            const status = prog?.status ?? 'not_started';

                            return (
                                <button
                                    key={lesson.id}
                                    onClick={() => onLessonClick({
                                        lessonId: lesson.id,
                                        title:    lesson.title,
                                        subject:  entry.subject,
                                        chapter:  lesson.chapter,
                                    })}
                                    className="w-full flex items-center gap-3 px-4 py-3 rounded-xl text-left transition-all duration-150"
                                    style={{
                                        background: 'rgba(255,255,255,0.03)',
                                        border: '1px solid rgba(255,255,255,0.05)',
                                    }}
                                    onMouseEnter={e => e.currentTarget.style.background = 'rgba(255,255,255,0.07)'}
                                    onMouseLeave={e => e.currentTarget.style.background = 'rgba(255,255,255,0.03)'}
                                >
                                    {/* Chapter badge */}
                                    <span
                                        className="text-xs font-mono shrink-0 w-7 h-7 flex items-center justify-center rounded-lg"
                                        style={{ background: colorSet.dark + '18', color: colorSet.dark }}
                                    >
                                        {lesson.chapter}
                                    </span>

                                    {/* Lesson title */}
                                    <span className="flex-1 text-sm" style={{ color: '#F0EEE8', fontFamily: 'IBM Plex Sans Arabic, sans-serif' }}>
                                        {lesson.title}
                                    </span>

                                    {/* Progress indicator */}
                                    <span className="text-xs shrink-0" style={{ color: STATUS_COLORS[status] }}>
                                        {STATUS_ICONS[status]}
                                        {prog?.minutes_studied > 0 && (
                                            <span className="ml-1 text-xs" style={{ color: '#6B6B7A' }}>
                                                {prog.minutes_studied}min
                                            </span>
                                        )}
                                    </span>

                                    {/* "Continuer" badge if in progress */}
                                    {status === 'in_progress' && (
                                        <span
                                            className="text-xs px-2 py-0.5 rounded-full shrink-0"
                                            style={{ background: '#F5A62322', color: '#F5A623' }}
                                        >
                                            Continuer →
                                        </span>
                                    )}
                                </button>
                            );
                        })
                    )}
                </div>
            )}
        </div>
    );
}
```

---

## STEP 8 — LESSON DRAWER: VIDEO + TIMER

Create `resources/js/Components/Planner/LessonDrawer.jsx`.
This is the main panel that slides in when a lesson is clicked.
It shows the YouTube video, the 30-min study timer, and the break screen.

```jsx
import { useState, useEffect, useRef, useCallback } from 'react';

const STUDY_SECONDS = 30 * 60;   // 30 minutes
const BREAK_SECONDS = 10 * 60;   // 10 minutes

export default function LessonDrawer({ lesson, progress, onClose, onProgressUpdate }) {
    // Video state
    const [video,       setVideo]       = useState(null);
    const [loadingVideo, setLoadingVideo] = useState(true);
    const [videoError,  setVideoError]  = useState(null);

    // Timer state
    const [phase,        setPhase]        = useState('study');       // 'study' | 'break' | 'done'
    const [secondsLeft,  setSecondsLeft]  = useState(STUDY_SECONDS);
    const [timerRunning, setTimerRunning] = useState(false);
    const [sessionCount, setSessionCount] = useState(0);
    const [totalMinutes, setTotalMinutes] = useState(progress?.minutes_studied ?? 0);

    const intervalRef = useRef(null);
    const startTimeRef = useRef(null);

    // ── Fetch best YouTube video on mount ──────────────────────────
    useEffect(() => {
        setLoadingVideo(true);
        fetch(`/api/planner/youtube-search?lesson_id=${encodeURIComponent(lesson.lessonId)}&title=${encodeURIComponent(lesson.title)}&subject=${encodeURIComponent(lesson.subject)}`, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(r => r.json())
        .then(res => {
            if (res.success) setVideo(res.data);
            else setVideoError('Aucune vidéo trouvée. Essayez une autre leçon.');
        })
        .catch(() => setVideoError('Erreur réseau. Vérifiez votre connexion.'))
        .finally(() => setLoadingVideo(false));
    }, [lesson.lessonId]);

    // ── Countdown timer logic ──────────────────────────────────────
    const tick = useCallback(() => {
        setSecondsLeft(prev => {
            if (prev <= 1) {
                clearInterval(intervalRef.current);
                setTimerRunning(false);

                if (phase === 'study') {
                    // Study done → switch to break
                    setTotalMinutes(m => {
                        const newTotal = m + 30;
                        saveProgress('in_progress', newTotal);
                        return newTotal;
                    });
                    setSessionCount(c => c + 1);
                    setPhase('break');
                    setSecondsLeft(BREAK_SECONDS);
                } else {
                    // Break done → back to study
                    setPhase('study');
                    setSecondsLeft(STUDY_SECONDS);
                }
                return 0;
            }
            return prev - 1;
        });
    }, [phase]);

    useEffect(() => {
        if (timerRunning) {
            intervalRef.current = setInterval(tick, 1000);
        }
        return () => clearInterval(intervalRef.current);
    }, [timerRunning, tick]);

    function startTimer() {
        setTimerRunning(true);
        saveProgress('in_progress', totalMinutes);
    }

    function pauseTimer() {
        setTimerRunning(false);
        saveProgress('in_progress', totalMinutes);
    }

    function markComplete() {
        clearInterval(intervalRef.current);
        setTimerRunning(false);
        saveProgress('completed', totalMinutes);
        onProgressUpdate(lesson.lessonId, { status: 'completed', minutes_studied: totalMinutes });
    }

    function continueAfterBreak() {
        setPhase('study');
        setSecondsLeft(STUDY_SECONDS);
        setTimerRunning(true);
    }

    function saveProgress(status, minutes) {
        onProgressUpdate(lesson.lessonId, { status, minutes_studied: minutes });

        fetch('/api/planner/progress', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
            },
            body: JSON.stringify({
                lesson_id:          lesson.lessonId,
                video_id:           video?.id ?? null,
                video_position_sec: 0,
                status,
                minutes_studied:    minutes,
            }),
        }).catch(() => {});
    }

    // ── Format mm:ss ──────────────────────────────────────────────
    function fmt(sec) {
        const m = Math.floor(sec / 60).toString().padStart(2, '0');
        const s = (sec % 60).toString().padStart(2, '0');
        return `${m}:${s}`;
    }

    const progress_pct = phase === 'study'
        ? ((STUDY_SECONDS - secondsLeft) / STUDY_SECONDS) * 100
        : ((BREAK_SECONDS - secondsLeft) / BREAK_SECONDS) * 100;

    // ── Render ────────────────────────────────────────────────────
    return (
        <>
            {/* Backdrop */}
            <div
                onClick={onClose}
                className="fixed inset-0 z-40"
                style={{ background: 'rgba(0,0,0,0.7)', backdropFilter: 'blur(4px)' }}
            />

            {/* Drawer panel */}
            <div
                className="fixed right-0 top-0 h-full z-50 overflow-y-auto"
                style={{
                    width: 'min(680px, 100vw)',
                    background: '#111118',
                    borderLeft: '1px solid rgba(255,255,255,0.06)',
                }}
            >
                {/* Header */}
                <div className="flex items-start justify-between p-6 pb-4 sticky top-0 z-10"
                     style={{ background: '#111118', borderBottom: '1px solid rgba(255,255,255,0.06)' }}>
                    <div>
                        <span className="text-xs font-semibold px-2 py-1 rounded-md mb-2 inline-block"
                              style={{ background: '#F5A62322', color: '#F5A623' }}>
                            Chapitre {lesson.chapter} · {lesson.subject}
                        </span>
                        <h2 className="text-lg font-semibold mt-1" style={{ color: '#F0EEE8', fontFamily: 'Clash Display, sans-serif' }}>
                            {lesson.title}
                        </h2>
                    </div>
                    <button
                        onClick={onClose}
                        className="text-xl ml-4 shrink-0 w-8 h-8 flex items-center justify-center rounded-lg"
                        style={{ color: '#6B6B7A', background: 'rgba(255,255,255,0.05)' }}
                    >
                        ✕
                    </button>
                </div>

                <div className="p-6 space-y-6">

                    {/* ── BREAK SCREEN (overlays video area) ── */}
                    {phase === 'break' && (
                        <div
                            className="rounded-2xl p-8 text-center"
                            style={{
                                background: 'linear-gradient(135deg, #00D4AA18, #7C6AF718)',
                                border: '1px solid rgba(0,212,170,0.2)',
                            }}
                        >
                            <div className="text-5xl mb-3">☕</div>
                            <h3 className="text-xl font-semibold mb-2" style={{ color: '#00D4AA', fontFamily: 'Clash Display, sans-serif' }}>
                                Pause bien méritée !
                            </h3>
                            <p className="text-sm mb-6" style={{ color: '#6B6B7A' }}>
                                Tu as étudié 30 minutes. Repose tes yeux, bois de l'eau, étire-toi.
                            </p>
                            <div
                                className="text-5xl font-mono font-bold mb-6"
                                style={{ color: '#F0EEE8', fontFamily: 'IBM Plex Mono, monospace' }}
                            >
                                {fmt(secondsLeft)}
                            </div>
                            <div className="w-full rounded-full h-2 mb-6" style={{ background: 'rgba(255,255,255,0.08)' }}>
                                <div
                                    className="h-2 rounded-full transition-all duration-1000"
                                    style={{ width: `${progress_pct}%`, background: '#00D4AA' }}
                                />
                            </div>
                            <div className="flex gap-3 justify-center">
                                {!timerRunning && (
                                    <button
                                        onClick={() => setTimerRunning(true)}
                                        className="px-4 py-2 rounded-xl text-sm"
                                        style={{ background: '#00D4AA22', color: '#00D4AA', border: '1px solid #00D4AA44' }}
                                    >
                                        Démarrer la pause
                                    </button>
                                )}
                                <button
                                    onClick={continueAfterBreak}
                                    className="px-4 py-2 rounded-xl text-sm"
                                    style={{ background: '#F5A623', color: '#0A0A0F', fontWeight: 600 }}
                                >
                                    Continuer maintenant →
                                </button>
                            </div>
                        </div>
                    )}

                    {/* ── VIDEO SECTION ── */}
                    {phase === 'study' && (
                        <div>
                            {loadingVideo && (
                                <div className="aspect-video rounded-2xl flex items-center justify-center"
                                     style={{ background: 'rgba(255,255,255,0.03)', border: '1px solid rgba(255,255,255,0.06)' }}>
                                    <div className="text-center">
                                        <div className="text-2xl mb-2 animate-spin">⟳</div>
                                        <p className="text-sm" style={{ color: '#6B6B7A' }}>
                                            Recherche de la meilleure vidéo…
                                        </p>
                                    </div>
                                </div>
                            )}

                            {videoError && !loadingVideo && (
                                <div className="aspect-video rounded-2xl flex items-center justify-center"
                                     style={{ background: 'rgba(255,255,255,0.03)', border: '1px solid rgba(239,68,68,0.2)' }}>
                                    <p className="text-sm text-center px-8" style={{ color: '#EF4444' }}>{videoError}</p>
                                </div>
                            )}

                            {video && !loadingVideo && (
                                <div>
                                    {/* YouTube embed */}
                                    <div className="aspect-video rounded-2xl overflow-hidden"
                                         style={{ border: '1px solid rgba(255,255,255,0.06)' }}>
                                        <iframe
                                            src={video.embed_url}
                                            className="w-full h-full"
                                            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                                            allowFullScreen
                                            title={video.title}
                                        />
                                    </div>

                                    {/* 45-min cap warning */}
                                    {video.is_capped && (
                                        <div className="mt-3 px-4 py-3 rounded-xl text-sm"
                                             style={{ background: '#F5A62315', border: '1px solid #F5A62330', color: '#F5A623' }}>
                                            ⏱ Ce cours dure {video.duration_min} min. Nous t'en montrons 45 min.
                                            Tu pourras <strong>continuer demain</strong> depuis où tu t'es arrêté.
                                        </div>
                                    )}

                                    {/* Video metadata */}
                                    <div className="mt-3 flex flex-wrap gap-3 text-xs" style={{ color: '#6B6B7A' }}>
                                        <span>📺 {video.channel}</span>
                                        <span>👁 {Number(video.view_count).toLocaleString()} vues</span>
                                        <span>⏱ {video.duration_min} min</span>
                                        <span>👍 {Number(video.like_count).toLocaleString()}</span>
                                    </div>

                                    {/* Top comments */}
                                    {video.top_comments?.length > 0 && (
                                        <div className="mt-4 space-y-2">
                                            <p className="text-xs font-semibold mb-2" style={{ color: '#6B6B7A' }}>
                                                💬 Ce que disent les élèves
                                            </p>
                                            {video.top_comments.map((c, i) => (
                                                <div key={i}
                                                     className="px-3 py-2 rounded-xl text-xs"
                                                     style={{ background: 'rgba(255,255,255,0.03)', border: '1px solid rgba(255,255,255,0.05)', color: '#F0EEE8' }}>
                                                    <span className="font-medium" style={{ color: '#6B6B7A' }}>{c.author}: </span>
                                                    {c.text}
                                                </div>
                                            ))}
                                        </div>
                                    )}
                                </div>
                            )}
                        </div>
                    )}

                    {/* ── STUDY TIMER ── */}
                    {phase === 'study' && (
                        <div
                            className="rounded-2xl p-5"
                            style={{ background: 'rgba(255,255,255,0.03)', border: '1px solid rgba(255,255,255,0.06)' }}
                        >
                            <div className="flex items-center justify-between mb-3">
                                <span className="text-xs font-semibold uppercase tracking-wider" style={{ color: '#6B6B7A' }}>
                                    Session {sessionCount + 1} · Temps d'étude
                                </span>
                                <span className="text-xs" style={{ color: '#6B6B7A' }}>
                                    Total : {totalMinutes} min étudiées
                                </span>
                            </div>

                            {/* Big timer */}
                            <div className="text-center py-4">
                                <div
                                    className="text-6xl font-bold font-mono"
                                    style={{
                                        color: secondsLeft < 300 ? '#EF4444' : '#F0EEE8',
                                        fontFamily: 'IBM Plex Mono, monospace',
                                        transition: 'color .5s',
                                    }}
                                >
                                    {fmt(secondsLeft)}
                                </div>
                                <p className="text-xs mt-1" style={{ color: '#6B6B7A' }}>
                                    {timerRunning ? '— en cours —' : '— en pause —'}
                                </p>
                            </div>

                            {/* Progress bar */}
                            <div className="w-full rounded-full h-1.5 mb-4" style={{ background: 'rgba(255,255,255,0.08)' }}>
                                <div
                                    className="h-1.5 rounded-full transition-all duration-1000"
                                    style={{
                                        width: `${progress_pct}%`,
                                        background: secondsLeft < 300 ? '#EF4444' : '#F5A623',
                                    }}
                                />
                            </div>

                            {/* Controls */}
                            <div className="flex gap-2 justify-center flex-wrap">
                                {!timerRunning ? (
                                    <button
                                        onClick={startTimer}
                                        className="px-5 py-2.5 rounded-xl text-sm font-semibold"
                                        style={{ background: '#F5A623', color: '#0A0A0F' }}
                                    >
                                        ▶ {sessionCount === 0 ? 'Démarrer la session' : 'Reprendre'}
                                    </button>
                                ) : (
                                    <button
                                        onClick={pauseTimer}
                                        className="px-5 py-2.5 rounded-xl text-sm font-semibold"
                                        style={{ background: 'rgba(255,255,255,0.08)', color: '#F0EEE8' }}
                                    >
                                        ⏸ Pause
                                    </button>
                                )}
                                <button
                                    onClick={markComplete}
                                    className="px-5 py-2.5 rounded-xl text-sm font-semibold"
                                    style={{ background: '#22C55E22', color: '#22C55E', border: '1px solid #22C55E44' }}
                                >
                                    ✓ Leçon terminée
                                </button>
                            </div>

                            {/* Rule reminder */}
                            <p className="text-center text-xs mt-4" style={{ color: '#6B6B7A' }}>
                                30 min d'étude → 10 min de pause → continuer
                            </p>
                        </div>
                    )}

                </div>
            </div>
        </>
    );
}
```

---

## STEP 9 — ADD ROUTE TO web.php AND SIDEBAR

In `routes/web.php`, inside the auth middleware group, add:

```php
Route::get('/planner', [PlannerPageController::class, 'index'])->name('planner.index');
```

Create `app/Http/Controllers/PlannerPageController.php`:

```php
<?php

namespace App\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;

class PlannerPageController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Planner/Index');
    }
}
```

In `Sidebar.jsx`, add this nav item to the list:

```jsx
{ href: '/planner', label: 'Planificateur', icon: '📅' }
```

---

## STEP 10 — VERIFICATION CHECKLIST

After building, verify each item works:

- [ ] `php artisan migrate` — `lesson_progress` table created successfully
- [ ] `php artisan route:list | grep planner` — shows 3 API routes + 1 web route
- [ ] Open `/planner` → week timetable shows, correct subjects per day
- [ ] Click a day → subject blocks appear with lesson titles listed
- [ ] Click a lesson → drawer slides in from right
- [ ] Drawer fetches and shows YouTube video (check Network tab — `/api/planner/youtube-search` returns 200)
- [ ] Video is embedded on `youtube-nocookie.com` domain
- [ ] If video > 45 min → amber banner shows + `&end=2700` in iframe src
- [ ] Top 3 comments load below the video
- [ ] Click "Démarrer la session" → timer counts down from 30:00
- [ ] Timer reaches 0:00 → break screen appears automatically
- [ ] Break screen shows 10:00 countdown
- [ ] "Continuer maintenant" → back to study phase, timer resets to 30:00
- [ ] "Leçon terminée" button → lesson marked ✓ in the list, progress saved to DB
- [ ] Lesson shows "◑ Continuer →" badge if status is `in_progress`
- [ ] Refresh page → progress persists (loaded from DB on mount)
- [ ] `npm run build` → zero errors

---

## HARD RULES FOR THIS FEATURE

1. YouTube embeds ALWAYS use `youtube-nocookie.com/embed/{id}` — never `youtube.com`
2. Videos longer than 45 min get `&end=2700` appended to embed URL + show the amber warning banner
3. The break timer is mandatory — it cannot be skipped (only "Continuer maintenant" resets it early)
4. YouTube API calls go through the Laravel backend — never call YouTube directly from React
5. Cache YouTube results 24h per lesson to protect API quota
6. Progress is saved to DB on every timer pause, phase change, and lesson complete
7. The `lesson_id` field in DB matches the IDs in `lessons.js` (e.g. `'svt-1'`, `'math-3'`)

---

*Feature: Study Planner · Timetable → Lesson List → YouTube → 30/10 Timer*
*Stack: Laravel 13 · React 18 · Inertia.js · YouTube Data API v3 · MySQL*
