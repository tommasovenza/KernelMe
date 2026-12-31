<?php

use App\Models\EmailReceived;
use App\Models\PageView;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo('2026-06-15 12:00:00');
});

it('deletes page views older than 12 months', function () {
    foreach (['2025-06-14 12:00:00', '2025-06-16 12:00:00'] as $date) {
        PageView::forceCreate([
            'path' => 'blog',
            'device' => 'desktop',
            'browser' => 'Chrome',
            'os' => 'Linux',
            'created_at' => $date,
        ]);
    }

    $this->artisan('model:prune', ['--model' => [PageView::class]])->assertSuccessful();

    expect(PageView::pluck('created_at')->map->toDateString()->all())->toBe(['2025-06-16']);
});

it('deletes contact messages older than 12 months', function () {
    foreach (['2025-06-14 12:00:00', '2025-06-16 12:00:00'] as $date) {
        EmailReceived::forceCreate([
            'first_name' => 'Mario',
            'last_name' => 'Rossi',
            'email' => 'mario@example.com',
            'message' => 'Hello from the test',
            'privacy' => 'accepted',
            'created_at' => $date,
        ]);
    }

    $this->artisan('model:prune', ['--model' => [EmailReceived::class]])->assertSuccessful();

    expect(EmailReceived::pluck('created_at')->map->toDateString()->all())->toBe(['2025-06-16']);
});

it('schedules the deletion of both tables every day', function () {
    $event = collect(app(Schedule::class)->events())
        ->first(fn ($event) => str_contains($event->command ?? '', 'model:prune'));

    expect($event)->not->toBeNull();
    expect($event->expression)->toBe('0 0 * * *');
    expect($event->command)->toContain(PageView::class)->toContain(EmailReceived::class);
});
