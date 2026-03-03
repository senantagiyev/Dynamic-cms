<?php

namespace App\Services\AI;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

use Filament\Notifications\Notification;

class TextCheckAiService
{
    /**
     * Check text for errors using AI.
     *
     * @param string $text
     * @return array
     */
    public function checkText(string $text): array
    {
        // Check tokens
        if (auth()->user()->tokens <= 0) {
            Notification::make()
                ->title('Balansınız kifayət qədər deyil')
                ->danger()
                ->send();

            return [
                'status' => 'error',
                'message' => 'Yetersiz balans',
            ];
        }

        try {
            $response = Http::timeout(60)->post('https://ai-admin.azurewebsites.net/text-check', [
                'article' => $text,
            ]);

            if ($response->successful()) {
                $data = $response->json();

                if (isset($data['tokens'])) {
                    auth()->user()->decrement('tokens', $data['tokens']);
                }

                return $data;
            }

            Log::error('AI Text Check failed: ' . $response->body());

        } catch (\Exception $e) {
            Log::error('AI Text Check Exception: ' . $e->getMessage());
        }

        return [
            'status' => 'error',
            'message' => 'Service unavailable',
        ];
    }
}
