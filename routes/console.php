<?php

use App\Contracts\Services\BackupServiceInterface;
use App\Services\BackupService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
|--------------------------------------------------------------------------
| Daily Database Backup (Requirement 23.3)
|--------------------------------------------------------------------------
|
| Run the BackupService daily at 02:00 Asia/Jakarta (WIB). The service
| queues a mysqldump job and immediately prunes any backups older than
| the most recent 30, keeping retention bounded.
*/
Schedule::call(function (): void {
    app(BackupServiceInterface::class)->scheduleDaily();
})
    ->dailyAt(BackupService::SCHEDULE_TIME)
    ->timezone(BackupService::SCHEDULE_TIMEZONE)
    ->name('backup:daily')
    ->withoutOverlapping();
