<?php

use App\Models\User;

test('users can sign out and are returned to the login page', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('logout'))
        ->assertRedirect(route('login'))
        ->assertSessionHas('status', 'You have been signed out.');

    $this->assertGuest();
});

test('pending users can sign out', function () {
    $this->actingAs(User::factory()->pending()->create())
        ->post(route('logout'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
});
