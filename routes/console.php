<?php

use App\Services\BookingService;
use Illuminate\Support\Facades\Schedule;

// Release stock held by unpaid bookings after their payment deadline.
Schedule::call(fn () => app(BookingService::class)->expireOverdue())->everyMinute()->name('bookings:expire');

// Send upcoming pickup, upcoming return, and late return notifications.
Schedule::call(fn () => app(BookingService::class)->sendReminders())->everyFifteenMinutes()->name('bookings:reminders');
