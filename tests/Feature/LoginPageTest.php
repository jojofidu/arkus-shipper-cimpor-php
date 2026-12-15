<?php

use App\Models\User;

test('the login page renders the provider buttons without the dev panel outside local', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('Continue with Microsoft')
        ->assertSee('Continue with Google')
        ->assertDontSee('Development sign-in');
});

test('the login page shows the dev panel in the local environment', function () {
    pretendLocalEnvironment();

    $this->get(route('login'))->assertSee('Development sign-in');
});

test('signed-in users are redirected away from the login page', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('login'))
        ->assertRedirect(route('home'));
});
