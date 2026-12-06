<?php

use App\Models\AiUsageLog;
use App\Services\AI\AIUsageService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('sabayra:cleanup-stale-ai-reservations', function (AIUsageService $usageService): int {
    $cutoff = now()->subMinutes(15);
    $released = 0;

    AiUsageLog::withoutGlobalScopes()
        ->where('status', 'pending')
        ->where('created_at', '<', $cutoff)
        ->orderBy('created_at')
        ->chunkById(100, function ($logs) use ($usageService, &$released): void {
            foreach ($logs as $log) {
                $usageService->refundReservation(
                    $log,
                    'stale_reservation_timeout',
                    'Released stale AI credit reservation automatically after 15 minutes.'
                );
                $released++;
            }
        });

    $this->info("Released {$released} stale AI credit reservation(s).");

    return 0;
})->purpose('Release orphaned pending AI credit reservations back to tenant monthly ledgers');

Schedule::command('sabayra:send-daily-sales-summaries')
    ->dailyAt('23:55')
    ->withoutOverlapping();

Schedule::command('sabayra:cleanup-stale-ai-reservations')
    ->everyFifteenMinutes()
    ->withoutOverlapping();
