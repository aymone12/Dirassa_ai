<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class GoogleAiService
{
    /**
     * @throws ConnectionException
     */
    public function generateText(string $prompt, ?string $model = null): string
    {
        $modelName = $model ?: config('services.google_ai.model');

        // Gemini REST API requires the key as a URL query parameter, NOT in the body.
        $response = Http::acceptJson()
            ->timeout(30)
            ->withQueryParameters(['key' => $this->apiKey()])
            ->post($this->baseUrl() . "/models/{$modelName}:generateContent", [
                'contents' => [
                    [
                        'parts' => [
                            ['text' => $prompt],
                        ],
                    ],
                ],
                'generationConfig' => [
                    'temperature'     => 0.3,
                    'maxOutputTokens' => 2048,
                ],
            ]);

        if ($response->failed()) {
            $error = $response->json('error.message', 'Impossible de joindre le service Google AI pour le moment.');
            throw new RuntimeException($error);
        }

        return (string) data_get($response->json(), 'candidates.0.content.parts.0.text', '');
    }

    private function apiKey(): string
    {
        $key = config('services.google_ai.key');

        if (! is_string($key) || $key === '') {
            throw new RuntimeException('La clé API Google AI est manquante.');
        }

        return $key;
    }

    private function baseUrl(): string
    {
        return rtrim((string) config('services.google_ai.base_url'), '/');
    }
}
