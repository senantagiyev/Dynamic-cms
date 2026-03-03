<?php

namespace App\Services\AI;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;

use Filament\Notifications\Notification;

class ImagesGenerationService
{
    /**
     * @param string $prompt
     * @param string $directory
     * @param int $count
     * @return array 
     */
    public function generateImages(string $prompt, string $directory, int $count = 2): array
    {
        if (auth()->user()->tokens <= 0) {
            Notification::make()
                ->title('Balansınız kifayət qədər deyil')
                ->danger()
                ->send();

            return [];
        }

        $generatedImages = [];

        try {
            set_time_limit(500);

            $responses = Http::pool(function (\Illuminate\Http\Client\Pool $pool) use ($count, $prompt) {
                $requests = [];
                for ($i = 0; $i < $count; $i++) {
                    $requests[] = $pool->timeout(500)->post('https://ai-admin.azurewebsites.net/generate-image', [
                        'article' => $prompt,
                        'user_prompt' => 'realistic image'
                    ]);
                }
                return $requests;
            });

            foreach ($responses as $i => $response) {
                if (auth()->user()->tokens <= 0) {
                    break;
                }

                if ($response instanceof \Illuminate\Http\Client\Response && $response->successful()) {
                    $responseData = $response->json();

                    if (isset($responseData['tokens'])) {
                        auth()->user()->decrement('tokens', $responseData['tokens']);
                    }

                    $contents = $response->body();

                    if (isset($responseData['tokens']) && isset($responseData['image'])) {
                        $contents = base64_decode($responseData['image']);
                    }

                    if (strlen($contents) > 0) {
                        $filename = $directory . '/ai-' . time() . '-' . $i . '-' . Str::random(10) . '.jpg';
                        Storage::disk('public')->put($filename, $contents);
                        $generatedImages[] = $filename;
                    } else {
                        Log::error('AI Image Generation (Batch): Empty content for image ' . $i);
                    }
                } else {
                    $status = $response instanceof \Exception ? $response->getMessage() : $response->status();
                    Log::error('AI Image Generation (Batch): Request failed ' . $status);
                }
            }
        } catch (\Exception $e) {
            Log::error('AI Image Generation (Batch) Exception: ' . $e->getMessage());
        }

        return $generatedImages;
    }
}
