<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Deletes peer chat messages older than the retention period (config safespace.chat.retention_days).
\Illuminate\Support\Facades\Schedule::command('model:prune')->daily();

// Deletes phone numbers left over from sessions that finished more than a day ago.
\Illuminate\Support\Facades\Schedule::command('appointments:tidy')->hourly();
