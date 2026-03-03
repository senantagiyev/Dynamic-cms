<?php

namespace App\Services\AI;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

use Filament\Notifications\Notification;

class ContentCreationService
{
    public function generateMultiLanguageContent(string $sourceTitle, array $locales = ['az', 'en', 'ru']): array
    {
        Log::info("Starting generateMultiLanguageContent. User ID: " . auth()->id() . ", Tokens: " . auth()->user()->tokens);

        if (auth()->user()->tokens <= 0) {
            Log::warning("User has insufficient tokens.");
            Notification::make()
                ->title('Balansınız kifayət qədər deyil')
                ->danger()
                ->send();

            return [
                'short_text' => [],
                'content' => [],
                'title' => [],
                'failed_locales' => $locales,
                'description' => [],
                'short_description' => [],
            ];
        }

        $shortTextData = [];
        $contentData = [];
        $titleData = [];
        $descData = [];
        $shortDescData = [];
        $failedLocales = [];

        foreach ($locales as $locale) {

            if (auth()->user()->tokens <= 0) {
                $failedLocales[] = $locale;
                continue;
            }

            $prompt = $sourceTitle;
            if ($locale === 'az') {
                $prompt = "Siz peşəkar bir məzmun yaradıcısısınız. Aşağıdakı mövzuda Azərbaycan dilində ətraflı veb sayt məzmunu yazın. Mövzu: " . $sourceTitle . ". Yalnız Azərbaycan dilində yazın.";
            } elseif ($locale === 'en') {
                $prompt = "You are a professional content creator. Write detailed website content in English language based on the topic: " . $sourceTitle . ". Write ONLY in English.";
            } elseif ($locale === 'ru') {
                $prompt = "Вы профессиональный создатель контента. Напишите подробный контент для веб-сайта на русском языке на тему: " . $sourceTitle . ". Пишите ТОЛЬКО на русском языке.";
            }

            try {
                $response = Http::post('https://ai-admin.azurewebsites.net/generate', [
                    'user_prompt' => $prompt,
                    'website_content' => 'Safaroff digital agency'
                ]);

                if ($response->successful()) {
                    $result = $response->json();

                    if (isset($result['tokens'])) {
                        auth()->user()->decrement('tokens', $result['tokens']);
                    }

                    if (($result['status'] ?? '') === 'success') {
                        $shortTextData[$locale] = $result['short_content'] ?? '';
                        $contentData[$locale] = $result['content'] ?? '';
                        $titleData[$locale] = $result['title'] ?? '';
                        $descData[$locale] = $result['description'] ?? '';
                        $shortDescData[$locale] = $result['short_description'] ?? '';
                    } else {
                        $failedLocales[] = $locale;
                    }
                } else {
                    $failedLocales[] = $locale;
                    Log::error("AI Generation Failed for {$locale}: " . $response->body());
                }
            } catch (\Exception $e) {
                $failedLocales[] = $locale;
                Log::error("AI Exception for {$locale}: " . $e->getMessage());
            }
        }

        return [
            'short_text' => $shortTextData,
            'content' => $contentData,
            'title' => $titleData,
            'failed_locales' => $failedLocales,
            'description' => $descData,
            'short_description' => $shortDescData,
        ];
    }
}
