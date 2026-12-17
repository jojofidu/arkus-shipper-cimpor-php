<?php

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\ShipperCompany;
use App\Models\User;

test('dev login answers 404 outside the local environment', function () {
    $this->post(route('dev.login'), ['status' => 'ACTIVE', 'role' => 'ADMIN'])->assertNotFound();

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
        ->and($user->userRole())->toBeNull()
        ->and($user->auth_provider)->toBe('dev')
        ->and($user->last_login_at)->not->toBeNull();
})->with([
    ['PENDING', 'account.pending'],
    ['BLOCKED', 'account.blocked'],
]);

test('dev login signs in as an active user with the chosen role', function (string $role) {
    pretendLocalEnvironment();
    ShipperCompany::factory()->create();

    $this->post(route('dev.login'), ['status' => 'ACTIVE', 'role' => $role])
        ->assertRedirect(route('my-account'));

    $user = User::query()->sole();
    $this->assertAuthenticatedAs($user);
    expect($user->status)->toBe(UserStatus::Active)
        ->and($user->userRole())->toBe(UserRole::from($role));
})->with(['ADMIN', 'VIEWER', 'SHIPPER_AGENT']);

test('the dev shipper agent works for the first shipper company', function () {
    pretendLocalEnvironment();
    $firstCompany = ShipperCompany::factory()->create();
    ShipperCompany::factory()->create();

    $this->post(route('dev.login'), ['status' => 'ACTIVE', 'role' => 'SHIPPER_AGENT']);

    expect(User::query()->sole()->shipperCompany?->id)->toBe($firstCompany->id);
});

test('dev login cannot create a shipper agent before any company exists', function () {
    pretendLocalEnvironment();

    $this->post(route('dev.login'), ['status' => 'ACTIVE', 'role' => 'SHIPPER_AGENT'])
        ->assertSessionHasErrors(['role' => 'There is no shipper company yet. Run "php artisan db:seed" first.']);

    $this->assertGuest();
});

test('dev login reuses the dev user and resets it to the requested status and role', function () {
    pretendLocalEnvironment();

    $this->post(route('dev.login'), ['status' => 'ACTIVE', 'role' => 'ADMIN']);
    $this->post(route('logout'));
    User::query()->sole()->forceFill(['status' => UserStatus::Blocked])->save();

    $this->post(route('dev.login'), ['status' => 'ACTIVE', 'role' => 'ADMIN']);

    expect(User::query()->sole()->isAdmin())->toBeTrue();
});

test('dev login requires a role for active users', function () {
    pretendLocalEnvironment();

    $this->post(route('dev.login'), ['status' => 'ACTIVE'])
        ->assertSessionHasErrors(['role' => 'The role field is required.']);

    $this->assertGuest();
});

test('dev login rejects an unknown status', function () {
    pretendLocalEnvironment();

    $this->post(route('dev.login'), ['status' => 'ADMIN'])
        ->assertSessionHasErrors(['status' => 'The selected status is invalid.']);

    $this->assertGuest();
});
