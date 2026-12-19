<?php

use App\Models\PersonalAccessToken;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Storage;

Artisan::command('inspire', function (): void {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Hafta 10: Canlı sunucuda cron (php artisan schedule:run) ile günlük bakım görevleri
Schedule::call(function (): void {
    PersonalAccessToken::query()
        ->whereNotNull('expires_at')
        ->where('expires_at', '<', now())
        ->delete();
})->dailyAt('03:00')->name('prune-expired-api-tokens');

Schedule::call(function (): void {
    $cutoff = now()->subDays(14)->timestamp;
    foreach (Storage::disk('local')->files('reports') as $file) {
        if (Storage::disk('local')->lastModified($file) < $cutoff) {
            Storage::disk('local')->delete($file);
        }
    }
})->weekly()->name('prune-old-queued-reports');
