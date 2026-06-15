<?php

require __DIR__ . '/../vendor/autoload.php';

$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$key = config('services.youtube.key');
$baseUrl = rtrim((string) config('services.youtube.base_url', 'https://www.googleapis.com/youtube/v3'), '/');

echo "=== Live API: video details for YCzE0EZvsC8 ===\n";
$details = Illuminate\Support\Facades\Http::timeout(20)->get($baseUrl . '/videos', [
    'part' => 'snippet,contentDetails,statistics',
    'id' => 'YCzE0EZvsC8',
    'key' => $key,
]);
echo "Status: {$details->status()}\n";
$item = $details->json('items.0');
if ($item) {
    echo 'Title: ' . ($item['snippet']['title'] ?? '?') . "\n";
    echo 'Channel: ' . ($item['snippet']['channelTitle'] ?? '?') . "\n";
    echo 'Duration: ' . ($item['contentDetails']['duration'] ?? '?') . "\n";
    echo 'Views: ' . ($item['statistics']['viewCount'] ?? '?') . "\n";
    echo 'Likes: ' . ($item['statistics']['likeCount'] ?? '?') . "\n";
} else {
    echo json_encode($details->json(), JSON_PRETTY_PRINT) . "\n";
}

echo "\n=== Live API path: uncatalogued lesson ===\n";
$youtube = app(App\Services\YouTubeService::class);

// Title not in curated catalog — forces API scoring path
$uncataloguedTitle = 'Réactions d estérification et saponification 2 bac maroc';
$reflection = new ReflectionClass($youtube);
$buildQuery = $reflection->getMethod('buildQuery');
$buildQuery->setAccessible(true);
$query = $buildQuery->invoke($youtube, $uncataloguedTitle, 'Chimie', 'BAC_PC', 'fr');
echo "Query: {$query}\n";

$searchVideos = $reflection->getMethod('searchVideos');
$searchVideos->setAccessible(true);
$candidates = $searchVideos->invoke($youtube, $query, 8, 'any', 'fr');
echo 'Candidates: ' . count($candidates) . "\n";
foreach (array_slice($candidates, 0, 5) as $c) {
    echo ' - ' . ($c['id'] ?? '?') . "\n";
}

$getDetails = $reflection->getMethod('getVideoDetails');
$getDetails->setAccessible(true);
$videoDetails = $getDetails->invoke($youtube, array_column($candidates, 'id'), false, 60);
echo 'Details fetched: ' . count($videoDetails) . "\n";
if (! empty($videoDetails[0])) {
    $best = $videoDetails[0];
    echo 'Top result: [' . $best['id'] . '] ' . $best['title'] . ' (' . $best['channel'] . ")\n";
    echo 'Duration min: ' . $best['duration_minutes'] . "\n";
    echo 'Views: ' . $best['view_count'] . "\n";
}

echo "\n=== Planner video search ===\n";
$planner = $youtube->findBestPlannerVideo('Les ondes mécaniques progressives', 'Physique-Chimie');
echo json_encode([
    'id' => $planner['id'] ?? null,
    'title' => $planner['title'] ?? null,
    'channel' => $planner['channel'] ?? null,
    'source' => $planner['source'] ?? null,
    'score' => $planner['relevance_score'] ?? null,
    'embed_url' => $planner['embed_url'] ?? null,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n";

echo "\n=== PASS/FAIL ===\n";
$pass = $details->successful()
    && count($candidates) > 0
    && count($videoDetails) > 0
    && ($planner['id'] ?? null) !== null;

echo $pass ? "ALL LIVE API TESTS PASSED\n" : "SOME TESTS FAILED\n";
exit($pass ? 0 : 1);
