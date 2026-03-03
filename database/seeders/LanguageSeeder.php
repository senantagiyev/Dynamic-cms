<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Language;

class LanguageSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $languages = [
            [
                'name' => 'Azərbaycan dili',
                'code' => 'az',
                'status' => true,
                'default' => true,
            ],
            [
                'name' => 'English',
                'code' => 'en',
                'status' => true,
                'default' => false,
            ],
            [
                'name' => 'Русский',
                'code' => 'ru',
                'status' => true,
                'default' => false,
            ],
        ];

        foreach ($languages as $lang) {
            Language::updateOrCreate(['code' => $lang['code']], $lang);
        }
    }
}
