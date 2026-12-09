<?php

use App\Services\AppointmentService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('appointments:remind {--date= : Date to remind for (defaults to tomorrow)}', function (AppointmentService $appointments) {
    $date = $this->option('date') ? Carbon::parse($this->option('date')) : today()->addDay();
    $count = $appointments->sendReminders($date);
    $this->info("Queued {$count} appointment reminder(s) for {$date->format('d M Y')}.");
})->purpose('Send WhatsApp reminders for confirmed appointments');

Schedule::command('appointments:remind')->dailyAt('10:00')->withoutOverlapping();
