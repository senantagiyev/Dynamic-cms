<?php

namespace App\Filament\Resources\BannerResource\Pages;

use App\Filament\Resources\BannerResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Str;

class CreateBanner extends CreateRecord
{
    protected static string $resource = BannerResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (request()->hasFile('image')) {
            $image = request()->file(key: 'image');

            $allowedExt = ['jpg', 'jpeg', 'png', 'webp', 'avif'];
            $allowedMime = ['image/jpeg', 'image/png', 'image/webp', 'image/avif'];

            $clientExt = strtolower($image->getClientOriginalExtension());
            if (!in_array($clientExt, $allowedExt, true)) {
                throw new \Exception('Şəkil genişlənməsi icazə verilmir.');
            }

            $realMime = mime_content_type($image->getRealPath());
            if (!in_array($realMime, $allowedMime, true)) {
                throw new \Exception('MIME tipi uyğun deyil.');
            }

            $imgInfo = @getimagesize($image->getRealPath());
            if ($imgInfo === false) {
                throw new \Exception('Fayl şəkil kimi tanınmadı.');
            }

            $fileName = Str::random(28) . '.' . $clientExt;
            $dir = public_path('uploads/banners');
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }

            $image->move($dir, $fileName);
            $data['image'] = 'uploads/banners/' . $fileName;
        }

        return $data;
    }

    protected function authorizeAccess(): void
    {
        if (auth()->user()->cannot(abilities: 'create_banner')) {
            abort(403);
        }
    }
}
