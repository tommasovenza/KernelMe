<?php

use App\Models\PageView;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;

uses(RefreshDatabase::class);

it('tracks a guest visit', function () {
    $this->get('/privacy-policy');

    expect(PageView::count())->toBe(1);
    expect(PageView::first()->path)->toBe('privacy-policy');
});

it('does not track a logged-in user', function () {
    $this->actingAs(User::factory()->create())->get('/privacy-policy');

    expect(PageView::count())->toBe(0);
});

it('does not track bots', function () {
    $this->withHeader('User-Agent', 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)')
        ->get('/privacy-policy');

    expect(PageView::count())->toBe(0);
});

it('does not track POST requests', function () {
    $this->post('/contact-form', []);

    expect(PageView::count())->toBe(0);
});

it('does not track excluded paths', function () {
    $this->get('/sitemap.xml');
    $this->get('/login');

    expect(PageView::count())->toBe(0);
});

it('does not track the redirect after logout', function () {
    $this->withSession(['skip_tracking' => true])->get('/privacy-policy');

    expect(PageView::count())->toBe(0);
});

it('stores a hash and never the IP', function () {
    $this->get('/privacy-policy');

    $view = PageView::first();
    expect(strlen($view->visitor_hash))->toBe(64);
    expect($view->visitor_hash)->not->toContain('127.0.0.1');
});

it('does not write the IP in the log when geolocation fails', function () {
    // 127.0.0.1 is never in the geolocation database
    Log::shouldReceive('warning')
        ->once()
        ->withArgs(fn ($message) => !str_contains($message, '127.0.0.1'));

    $this->get('/privacy-policy')->assertOk();
});

it('does not track a browser with the no_track cookie', function () {
    $this->withCookie('no_track', '1')->get('/privacy-policy');

    expect(PageView::count())->toBe(0);
});