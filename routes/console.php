<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Schedule::command('habits:send-reminders')
    ->everyMinute()
    ->runInBackground()
    ->appendOutputTo(storage_path('logs/reminders.log'));