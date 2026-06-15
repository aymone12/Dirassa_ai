<?php

require __DIR__ . '/../vendor/autoload.php';

$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$key = config('services.youtube.key');
$baseUrl = rtrim((string) config('services.youtube.base_url', 'https://www.googleapis.com/youtube/v3'), '/');

echo "=== YouTube API Health Check ===\n";
echo 'API key configured: ' . (empty($key) ? 'NO' : 'YES (' . strlen($key) . ' chars)') . "\n\n";

$search = Illuminate\Support\Facades\Http::timeout(20)->get($baseUrl . '/search', [
    'part' => 'snippet',
    'q' => 'les ondes mécaniques progressives 2 bac physique maroc',
    'type' => 'video',
    'regionCode' => 'MA',
    'relevanceLanguage' => 'fr',
    'maxResults' => 5,
    'key' => $key,
]);

echo "Search HTTP status: {$search->status()}\n";
if ($search->failed()) {
    echo json_encode($search->json(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n";
    exit(1);
}

$items = $search->json('items') ?? [];
echo 'Search results: ' . count($items) . "\n";
foreach ($items as $item) {
    $id = $item['id']['videoId'] ?? '?';
    $title = $item['snippet']['title'] ?? '?';
    $channel = $item['snippet']['channelTitle'] ?? '?';
    echo " - [{$id}] {$title} ({$channel})\n";
}

$targetFound = collect($items)->contains(fn ($item) => ($item['id']['videoId'] ?? '') === 'YCzE0EZvsC8');
echo "\nTarget video YCzE0EZvsC8 in search: " . ($targetFound ? 'YES' : 'NO (API may return different ranking)') . "\n\n";

$youtube = app(App\Services\YouTubeService::class);
$catalog = app(App\Services\CuratedYouTubeCatalog::class);

$title = 'Les ondes mécaniques progressives 2 bac';

echo "=== Curated Catalog (FR) ===\n";
$curated = $catalog->resolve($title, 'pc', 'fr');
echo json_encode($curated, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n\n";

echo "=== YouTubeService findBestVideo (FR) ===\n";
$bestFr = $youtube->findBestVideo($title, 'Physique-Chimie', 'BAC_PC', 'fr', 'pc');
echo json_encode($bestFr, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n\n";

echo "=== YouTubeService findBestVideo (AR) ===\n";
$bestAr = $youtube->findBestVideo($title, 'Physique-Chimie', 'BAC_PC', 'ar', 'pc');
echo json_encode($bestAr, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n\n";

echo "=== YouTubeService findCourseVideos bundle ===\n";
$bundle = $youtube->findCourseVideos($title, 'Physique-Chimie', 'BAC_PC', 'fr', 'pc');
echo json_encode($bundle, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n\n";

$primaryId = $bundle['primary']['id'] ?? null;
$source = $bundle['primary']['source'] ?? null;
echo "=== RESULT ===\n";
echo 'Primary video ID: ' . ($primaryId ?? 'NONE') . "\n";
echo 'Source: ' . ($source ?? 'NONE') . "\n";
echo 'Expected ID YCzE0EZvsC8: ' . ($primaryId === 'YCzE0EZvsC8' ? 'PASS' : 'CHECK') . "\n";
echo 'API working (not blocked): ' . ($search->successful() ? 'PASS' : 'FAIL') . "\n";

exit($search->successful() && $primaryId ? 0 : 1);
