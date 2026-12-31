<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('shows the privacy policy with the DB-IP attribution', function () {
    $this->get('/privacy-policy')
        ->assertOk()
        ->assertSeeText('IP Geolocation by DB-IP')
        ->assertSee('href="https://db-ip.com"', false)
        ->assertSee('href="https://creativecommons.org/licenses/by/4.0/"', false);
});
