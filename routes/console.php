<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// TugasHub Phase 5: notifikasi terjadwal (jangan hapus baris ini)
\Illuminate\Support\Facades\Schedule::command('tugashub:send-scheduled-notifications')
    ->name('tugashub-notifications')
    ->everyMinute()
    ->withoutOverlapping(10);
