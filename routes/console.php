<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Deadline Tugas
Schedule::command('monisa:assignment-deadline-notifications')
    ->everyFifteenMinutes()
    ->withoutOverlapping();

// Deadline Kuis
Schedule::command('monisa:quiz-deadline-notifications')
    ->everyFifteenMinutes()
    ->withoutOverlapping();

// Pengingat presensi siswa
Schedule::command('monisa:attendance-reminder-notifications')
    ->weekdays()
    ->dailyAt('06:30')
    ->withoutOverlapping();