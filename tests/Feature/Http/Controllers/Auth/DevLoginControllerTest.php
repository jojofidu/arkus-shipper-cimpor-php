<?php

use App\Enums\UserStatus;
use App\Models\User;

test('dev login answers 404 outside the local environment', function () {
    $this->post(route('dev.login'), ['status' => 'ACTIVE'])->assertNotFound();

    $this->assertGuest();
    expect(User::query()->count())->toBe(0);
});

test('dev login signs in as a user with the chosen status', function (string $status, string $expectedRouteName) {
    pretendLocalEnvironment();

    $this->post(route('dev.login'), ['status' => $status])
        ->assertRedirect(route($expectedRouteName));

    $user = User::query()->sole();
    $this->assertAuthenticatedAs($user);
    expect($user->status)->toBe(UserStatus::from($status))
        ->and($user->auth_provider)->toBe('dev')
        ->and($user->last_login_at)->not->toBeNull();
})->with([
    ['ACTIVE', 'my-account'],
    ['PENDING', 'account.pending'],
    ['BLOCKED', 'account.blocked'],
]);

test('dev login reuses the existing dev user', function () {
    pretendLocalEnvironment();

    $this->post(route('dev.login'), ['status' => 'ACTIVE']);
    $this->post(route('logout'));
    $this->post(route('dev.login'), ['status' => 'ACTIVE']);

    expect(User::query()->count())->toBe(1);
});

test('dev login rejects an unknown status', function () {
    pretendLocalEnvironment();

    $this->post(route('dev.login'), ['status' => 'ADMIN'])
        ->assertSessionHasErrors(['status' => 'The selected status is invalid.']);

    $this->assertGuest();
});
