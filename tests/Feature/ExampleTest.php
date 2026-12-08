<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('redirects guests from the member dashboard to sign-in', function () {
    $this->get(route('dashboard.index'))->assertRedirect(route('sign-in-form'));
});

it('shows the member dashboard for logged in users', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('dashboard.index'))
        ->assertOk()
        ->assertSee('Perpustakaanku');
});
