<?php

require __DIR__ . '/../vendor/autoload.php';

$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$user = App\Models\User::query()->where('email', 'student@dirassa.ma')->first();
$student = $user?->student;

if (! $user || ! $student) {
    echo "Student account missing.\n";
    exit(1);
}

Illuminate\Support\Facades\Auth::login($user);

function hit(string $method, string $uri, array $params = []): array
{
    $request = Illuminate\Http\Request::create($uri, $method, $params);
    $request->headers->set('Accept', 'application/json');
    $response = app()->handle($request);
    $json = json_decode($response->getContent(), true);

    return [
        'status' => $response->getStatusCode(),
        'ok' => $response->getStatusCode() >= 200 && $response->getStatusCode() < 300,
        'data' => $json['data'] ?? $json,
        'message' => $json['message'] ?? null,
    ];
}

$report = [];

$report['account'] = [
    'email' => $user->email,
    'verified' => (bool) $user->email_verified_at,
    'level' => $student->level,
    'onboarding_complete' => (bool) $student->onboarding_complete,
    'bac_readiness' => $student->bac_readiness,
    'permissions' => $user->getAllPermissions()->pluck('name')->values()->all(),
];

$report['pages_api'] = [
    'dashboard_stats' => hit('GET', '/api/dashboard/stats'),
    'courses' => hit('GET', '/api/courses'),
    'course_detail' => hit('GET', '/api/courses/' . (App\Models\Course::query()->value('id') ?? 1), ['language' => 'fr']),
    'exams_archives' => hit('GET', '/api/exams'),
    'exam_simulator' => hit('GET', '/api/exam-simulator'),
    'planner_progress' => hit('GET', '/api/planner/progress'),
    'planner_stats' => hit('GET', '/api/planner/stats'),
    'homework_history' => hit('GET', '/api/homework'),
    'leaderboard' => hit('GET', '/api/leaderboard'),
];

$course = App\Models\Course::query()->where('title', 'like', '%ondes%')->first();
$report['youtube_course'] = $course ? [
    'id' => $course->id,
    'title' => $course->title,
    'video_id' => $course->youtube_metadata['id'] ?? null,
    'duration' => $course->youtube_metadata['duration_minutes'] ?? null,
    'views' => $course->youtube_metadata['view_count'] ?? null,
] : null;

$exams = App\Models\Exam::query()->get(['id', 'title', 'pdf_url', 'file_path']);
$private = Illuminate\Support\Facades\Storage::disk('private');
$public = Illuminate\Support\Facades\Storage::disk('public');

$report['exam_pdfs'] = $exams->map(function ($exam) use ($private, $public) {
    $privateExists = $exam->file_path ? $private->exists($exam->file_path) : false;
    $publicExists = $exam->pdf_url ? file_exists(public_path(ltrim($exam->pdf_url, '/'))) : false;

    return [
        'title' => $exam->title,
        'pdf_url' => $exam->pdf_url,
        'file_path' => $exam->file_path,
        'private_storage' => $privateExists,
        'public_path' => $publicExists,
        'downloadable' => $privateExists || $publicExists,
    ];
})->all();

$report['counts'] = [
    'courses' => App\Models\Course::count(),
    'exercises' => App\Models\Exercise::count(),
    'exams' => App\Models\Exam::count(),
    'mock_exams' => App\Models\MockExam::count(),
];

echo json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n";
