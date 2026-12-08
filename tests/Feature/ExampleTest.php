<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('redirects guests from dashboard to sign-in', function () {
    $this->get('/')->assertRedirect(route('sign-in-form'));
});

it('shows the user dashboard for logged in users', function () {
    $this->actingAs(User::factory()->create())
        ->get('/')
        ->assertOk();
});
