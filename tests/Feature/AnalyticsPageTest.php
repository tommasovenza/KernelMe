<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('redirects guests to the login', function () {
    $this->get('/analytics')->assertRedirect('/login');
});

it('shows analytics to a logged-in user', function () {
    $this->actingAs(User::factory()->create())
        ->get('/analytics')
        ->assertOk()
        ->assertViewIs('layout.analytics')
        ->assertViewHas('days', 30);
});

it('accepts only the allowed periods', function ($value, $expected) {
    $this->actingAs(User::factory()->create())
        ->get('/analytics?days=' . $value)
        ->assertOk()
        ->assertViewHas('days', $expected);
})->with([
    ['7', 7],
    ['30', 30],
    ['90', 90],
    ['365', 30],
    ['-7', 30],
    ['abc', 30],
]);

it('shows the menu link to a logged-in user', function () {
    $response = $this->actingAs(User::factory()->create())->get('/privacy-policy');

    // desktop and mobile menu
    $link = '<a href="' . route('analytics') . '">Analytics</a>';
    expect(substr_count($response->getContent(), $link))->toBe(2);
});

it('hides the menu link from guests', function () {
    $this->get('/privacy-policy')->assertOk()->assertDontSee(route('analytics'), false);
});

it('is noindex and has no canonical', function () {
    $this->actingAs(User::factory()->create())
        ->get('/analytics')
        ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
        ->assertDontSee('rel="canonical"', false);
});

it('keeps the canonical on public pages', function () {
    $this->get('/privacy-policy')
        ->assertSee('<link rel="canonical" href="' . route('privacy') . '">', false)
        ->assertDontSee('name="robots"', false);
});
