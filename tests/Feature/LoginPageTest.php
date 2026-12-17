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

test('the dev panel sends the chosen role with each active sign-in option', function (string $role) {
    pretendLocalEnvironment();

    $this->get(route('login'))->assertSee('formaction="'.route('dev.login', ['role' => $role]).'"', escape: false);
})->with(['ADMIN', 'VIEWER', 'SHIPPER_AGENT']);

test('signed-in users are redirected away from the login page', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('login'))
        ->assertRedirect(route('home'));
});

test('provider buttons link to sign-in only when the provider is configured', function () {
    config([
        'services.microsoft.client_id' => 'microsoft-client-id',
        'services.microsoft.client_secret' => 'microsoft-client-secret',
        'services.google.client_id' => null,
    ]);

    $this->get(route('login'))
        ->assertSee(route('auth.redirect', 'microsoft'))
        ->assertDontSee(route('auth.redirect', 'google'))
        ->assertSee('Some sign-in options are not configured yet.');
});
