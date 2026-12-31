<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use App\Models\EmailReceived;
use App\Models\PageView;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Delete page views and contact messages older than 12 months, as the privacy policy says
// (in production it needs the cron that runs schedule:run every minute)
Schedule::command('model:prune', ['--model' => [PageView::class, EmailReceived::class]])->daily();
