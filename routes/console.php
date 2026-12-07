<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('model:prune')->daily();
Schedule::command('mumder:prune-exports')->daily();
// Audit trail retention: entries older than activitylog.delete_records_older_than_days (365) are removed.
Schedule::command('activitylog:clean')->daily();

if (config('queue.schedule_worker') && config('queue.default') === 'database') {
    Schedule::command('queue:work database --stop-when-empty --max-time=50 --timeout=50')
        ->everyMinute()->withoutOverlapping(5);
}
