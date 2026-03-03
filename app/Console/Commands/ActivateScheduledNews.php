<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Backend\News;

class ActivateScheduledNews extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'news:activate';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Activate scheduled news';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        News::where('is_active', false)
            ->whereNotNull('activate_at')
            ->where('activate_at', '<=', now())
            ->update([
                'is_active' => true,
            ]);
    }
}
