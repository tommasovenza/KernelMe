<?php

use App\Models\PageView;
use App\Services\AnalyticsService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    // fixed time, so the period does not depend on when the tests run
    $this->travelTo('2026-06-15 12:00:00');
    config(['app.url' => 'https://example.com']);

    $this->analytics = new AnalyticsService();
});

function createPageView(array $data = []): PageView
{
    return PageView::forceCreate(array_merge([
        'path' => 'blog',
        'device' => 'desktop',
        'browser' => 'Chrome',
        'os' => 'Linux',
        'visitor_hash' => str_repeat('a', 64),
    ], $data));
}

it('counts visits and unique visitors', function () {
    createPageView();
    createPageView();
    createPageView(['visitor_hash' => str_repeat('b', 64)]);

    expect($this->analytics->summary(7))->toBe(['visits' => 3, 'visitors' => 2]);
});

it('returns zero when there are no visits', function () {
    expect($this->analytics->summary(7))->toBe(['visits' => 0, 'visitors' => 0]);
    expect($this->analytics->topPages(7))->toBeEmpty();
});

it('counts only the visits of the period', function () {
    createPageView(['path' => 'today']);
    createPageView(['path' => 'first-day', 'created_at' => '2026-06-09 00:00:00']);
    createPageView(['path' => 'too-old', 'created_at' => '2026-06-08 23:59:59']);

    expect($this->analytics->summary(7)['visits'])->toBe(2);
    expect($this->analytics->topPages(7)->pluck('label')->all())->toBe(['first-day', 'today']);
    expect($this->analytics->summary(30)['visits'])->toBe(3);
});

it('returns every day of the period, even without visits', function () {
    createPageView();
    createPageView();
    createPageView(['created_at' => '2026-06-13 23:59:59']);

    expect($this->analytics->visitsPerDay(7)->all())->toBe([
        '2026-06-09' => 0,
        '2026-06-10' => 0,
        '2026-06-11' => 0,
        '2026-06-12' => 0,
        '2026-06-13' => 1,
        '2026-06-14' => 0,
        '2026-06-15' => 2,
    ]);
});

it('orders the rankings and keeps the first 10', function () {
    foreach (range(1, 12) as $number) {
        createPageView(['path' => 'page-' . $number]);
    }
    createPageView(['path' => 'page-12']);

    $pages = $this->analytics->topPages(7);

    expect($pages)->toHaveCount(10);
    expect($pages->first()->label)->toBe('page-12');
    expect((int) $pages->first()->visits)->toBe(2);
});

it('groups external referrers by host', function () {
    createPageView(['referrer' => 'https://www.google.com/']);
    createPageView(['referrer' => 'https://google.com/search?q=laravel']);
    createPageView(['referrer' => 'https://github.com/tommasovenza']);

    $referrers = $this->analytics->topReferrers(7);

    expect($referrers->pluck('visits', 'label')->all())->toBe(['google.com' => 2, 'github.com' => 1]);
});

it('excludes internal and missing referrers', function () {
    createPageView(['referrer' => 'https://example.com']);
    createPageView(['referrer' => 'https://www.example.com/blog']);
    createPageView(['referrer' => 'http://example.com:8888/music']);
    createPageView(['referrer' => null]);
    createPageView(['referrer' => 'not a url']);
    // similar hosts are external
    createPageView(['referrer' => 'https://example.com.evil.test/']);
    createPageView(['referrer' => 'https://other.test/?from=example.com']);

    expect($this->analytics->topReferrers(7)->pluck('label')->all())
        ->toBe(['example.com.evil.test', 'other.test']);
});

it('skips missing countries and utm sources', function () {
    createPageView();
    createPageView(['country' => 'IT', 'utm_source' => 'newsletter']);

    expect($this->analytics->topCountries(7)->pluck('label')->all())->toBe(['IT']);
    expect($this->analytics->topUtmSources(7)->pluck('label')->all())->toBe(['newsletter']);
});

it('groups unrecognised devices and browsers as Unknown', function () {
    createPageView(['device' => '', 'browser' => 'UNK']);
    createPageView(['device' => 'smartphone', 'browser' => '']);

    expect($this->analytics->topDevices(7)->pluck('label')->all())->toEqualCanonicalizing(['smartphone', 'Unknown']);
    expect($this->analytics->topBrowsers(7)->pluck('label')->all())->toBe(['Unknown']);
});
