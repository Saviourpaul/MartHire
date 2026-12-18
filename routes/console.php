<?php

use App\Models\InterviewRoomMessage;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Spatie\WebhookClient\Models\WebhookCall;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('workable:sync')->everyThirtyMinutes()->withoutOverlapping()->onOneServer();
Schedule::command('workable:dispatch-applications')->everyMinute()->withoutOverlapping()->onOneServer();
Schedule::command('notifications:drain-outbox')->everyMinute()->withoutOverlapping()->onOneServer();
Schedule::command('accounts:process-inactivity')->everyFifteenMinutes()->withoutOverlapping()->onOneServer();
Schedule::command('jobs:close-expired')->hourly()->withoutOverlapping()->onOneServer();
Schedule::command('job-applications:purge-failed')->daily()->withoutOverlapping()->onOneServer();
// Polar webhook log: rows older than webhook-client.delete_after_days (30) are removed.
Schedule::command('model:prune', ['--model' => [WebhookCall::class]])->daily()->withoutOverlapping()->onOneServer();
// Interview room chat: deleted interviews.room.chat_retention_days (90) after it was sent.
Schedule::command('model:prune', ['--model' => [InterviewRoomMessage::class]])->daily()->withoutOverlapping()->onOneServer();
