<?php

namespace App\Services\AI;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

use Filament\Notifications\Notification;

class OneImageGenerationService
{
    /**
     * Generate a single image and save it to the specified directory.
     *
     * @param string $prompt
     * @param string $directory Directory relative to public disk (e.g., 'announcements/main')
     * @return string Path to the saved file
     * @throws \Exception
     */
    public function generateImage(string $prompt, string $directory): string
    {
        if (auth()->user()->tokens <= 0) {
            Notification::make()
                ->title('Balansınız kifayət qədər deyil')
                ->danger()
                ->send();

            return '';
        }

        $response = Http::timeout(120)->post('https://ai-admin.azurewebsites.net/generate-image', [
            'article' => $prompt,
            'user_prompt' => 'realistic image'
        ]);

        if ($response->successful()) {
            $responseData = $response->json();

            if (isset($responseData['tokens'])) {
                auth()->user()->decrement('tokens', $responseData['tokens']);
            }

            $contents = $response->body();
            if (isset($responseData['tokens']) && isset($responseData['image'])) {
                $contents = base64_decode($responseData['image']);
            }

            if (strlen($contents) > 0) {
                $filename = $directory . '/ai-' . time() . '-' . Str::random(10) . '.jpg';
                Storage::disk('public')->put($filename, $contents);
                return $filename;
            } else {
                throw new \Exception('AI Image generation returned empty content.');
            }
        }

        throw new \Exception('AI Image generation failed: ' . $response->status());
    }
}
