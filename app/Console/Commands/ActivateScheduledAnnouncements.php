<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Backend\Announcement;

class ActivateScheduledAnnouncements extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'annoucements:publish';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Execute the console command.
     */
    public function handle()
    {
         Announcement::where('is_active', false)
            ->whereNotNull('activate_at')
            ->where('activate_at', '<=', now())
            ->update([
                'is_active' => true,
            ]);
    }
}
