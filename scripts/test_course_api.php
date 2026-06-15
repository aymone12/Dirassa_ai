<?php

require __DIR__ . '/../vendor/autoload.php';

$app = require __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$user = App\Models\User::query()->where('email', 'student@dirassa.ma')->first();
$course = App\Models\Course::query()->where('title', 'like', '%ondes mécaniques%')->first();

if (! $user || ! $course) {
    echo "Missing user or course.\n";
    exit(1);
}

Illuminate\Support\Facades\Auth::login($user);

$request = Illuminate\Http\Request::create("/api/courses/{$course->id}", 'GET', ['language' => 'fr']);
$request->headers->set('Accept', 'application/json');
$response = $app->handle($request);

echo "Course API status: {$response->getStatusCode()}\n";
$payload = json_decode($response->getContent(), true);
$data = $payload['data'] ?? [];

echo 'Course title: ' . ($data['title'] ?? '?') . "\n";
echo 'Video ID: ' . ($data['youtube_metadata']['id'] ?? '?') . "\n";
echo 'Channel: ' . ($data['youtube_metadata']['channel'] ?? '?') . "\n";
echo 'Duration: ' . ($data['youtube_metadata']['duration_minutes'] ?? '?') . " min\n";
echo 'Views: ' . ($data['youtube_metadata']['view_count'] ?? '?') . "\n";
echo 'Source: ' . ($data['youtube_metadata']['source'] ?? '?') . "\n";
echo 'Embed: ' . ($data['youtube_metadata']['embed_url'] ?? '?') . "\n";

$pass = $response->getStatusCode() === 200
    && ($data['youtube_metadata']['id'] ?? '') === 'YCzE0EZvsC8'
    && ($data['youtube_metadata']['duration_minutes'] ?? 0) > 0;

echo "\nCourse API test: " . ($pass ? 'PASS' : 'FAIL') . "\n";
exit($pass ? 0 : 1);
