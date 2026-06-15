<?php

$envPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . '.env';

if (! is_file($envPath)) {
    fwrite(STDERR, "ENV_FILE: MISSING\n");
    exit(1);
}

$env = file_get_contents($envPath) ?: '';

if (! preg_match('/^YOUTUBE_API_KEY=(.*)$/m', $env, $matches)) {
    fwrite(STDERR, "YOUTUBE_API_KEY: MISSING\n");
    exit(1);
}

$key = trim($matches[1], "\"' \t\r\n");

if ($key === '') {
    fwrite(STDERR, "YOUTUBE_API_KEY: EMPTY\n");
    exit(1);
}

echo "YOUTUBE_API_KEY: PRESENT\n";

$query = urlencode('bac maroc math');
$url = 'https://www.googleapis.com/youtube/v3/search?part=id&type=video&maxResults=1&q=' . $query . '&key=' . urlencode($key);
$context = stream_context_create([
    'http' => [
        'ignore_errors' => true,
        'timeout' => 15,
    ],
]);

$body = @file_get_contents($url, false, $context);
$status = $http_response_header[0] ?? 'NO_HTTP_STATUS';
echo "HTTP_STATUS: {$status}\n";

$json = json_decode($body ?: '', true);

if (isset($json['error'])) {
    $error = $json['error'];
    echo 'YOUTUBE_API: ERROR ' . ($error['code'] ?? 'unknown') . ' ' . ($error['status'] ?? 'unknown') . ' - ' . ($error['message'] ?? '') . "\n";
    exit(2);
}

echo 'YOUTUBE_API: OK items=' . count($json['items'] ?? []) . "\n";
