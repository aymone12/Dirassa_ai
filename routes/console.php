<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Storage;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('exam:scan', function () {
    $locations = [
        'public' => 'exams',
        'local' => 'public/exams',
        'private' => 'exams',
    ];

    $found = collect();

    foreach ($locations as $disk => $directory) {
        if (! array_key_exists($disk, config('filesystems.disks'))) {
            continue;
        }

        foreach (Storage::disk($disk)->allFiles($directory) as $file) {
            if (str_ends_with(strtolower($file), '.pdf')) {
                $found->push(['disk' => $disk, 'path' => $file]);
            }
        }
    }

    if ($found->isEmpty()) {
        $this->warn('No exam PDF files found in configured exam storage paths.');

        return 0;
    }

    $this->info("Found {$found->count()} exam PDF file(s):");
    $found->each(fn ($file) => $this->line("[{$file['disk']}] {$file['path']}"));

    return 0;
})->purpose('Scan configured storage disks for BAC exam PDF files');

Schedule::job(new \App\Jobs\SendParentWeeklySummary())->weeklyOn(1, '08:00');
Schedule::job(new \App\Jobs\SendParentInactivityAlerts())->dailyAt('18:00');
