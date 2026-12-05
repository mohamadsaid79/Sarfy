<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('rates:update')->everySixHours();
Schedule::command('bills:process')->dailyAt('08:00');
Schedule::command('reminders:send')->dailyAt('09:00');
Schedule::command('backup:send-telegram')->weeklyOn(5, '10:00'); // Every Friday at 10:00
