<?php

namespace App\Services\AI;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

use Filament\Notifications\Notification;

class TranslationAiService
{
    /**
     * Translate text using AI.
     *
     * @param string $text
     * @return array
     */
    public function translate(string $text): array
    {
        if (auth()->user()->tokens <= 0) {
            Notification::make()
                ->title('Balansınız kifayət qədər deyil')
                ->danger()
                ->send();

            return [];
        }

        try {
            $response = Http::timeout(60)
                ->withBody($text, 'text/plain')
                ->post('https://ai-admin.azurewebsites.net/translate-text');

            if ($response->successful()) {
                $data = $response->json();

                if (isset($data['tokens'])) {
                    auth()->user()->decrement('tokens', $data['tokens']);
                }

                if (($data['status'] ?? '') === 'success') {
                    $translations = [];
                    $translations['en'] = $data['english'] ?? '';
                    $translations['ru'] = $data['russian'] ?? '';
                    $translations['az'] = $data['azerbaijani'] ?? $text;

                    return $translations;
                }
            }

            Log::error('AI Translation failed: ' . $response->body());

        } catch (\Exception $e) {
            Log::error('AI Translation Exception: ' . $e->getMessage());
        }

        return [];
    }
}
