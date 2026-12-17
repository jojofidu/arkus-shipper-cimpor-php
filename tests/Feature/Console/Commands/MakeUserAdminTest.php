<?php

use App\Enums\UserAuditAction;
use App\Enums\UserRole;
use App\Models\AuditUser;
use App\Models\User;

test('makes a pending user an active administrator and audits it with no actor', function () {
    $user = User::factory()->pending()->create(['email' => 'Ana@Agency.com']);

    $this->artisan('users:make-admin', ['user' => 'ana@agency.com'])
        ->expectsOutputToContain('is now an active administrator')
        ->assertSuccessful();

    expect($user->fresh()->isAdmin())->toBeTrue()
        ->and(AuditUser::query()->sole())
        ->user_id->toBe($user->id)
        ->performed_by_user_id->toBeNull()
        ->action->toBe(UserAuditAction::Activated);
});

test('finds the user by ID', function () {
    $user = User::factory()->pending()->create();

    $this->artisan('users:make-admin', ['user' => (string) $user->id])->assertSuccessful();

    expect($user->fresh()->isAdmin())->toBeTrue();
});

test('removes the company of a shipper agent made administrator', function () {
    $user = User::factory()->shipperAgent()->create();

    $this->artisan('users:make-admin', ['user' => $user->email])->assertSuccessful();

    expect($user->fresh()->userRole())->toBe(UserRole::Admin)
        ->and($user->fresh()->shipperAgentProfile)->toBeNull();
});

test('asks for the ID when several users share the email', function () {
    User::factory()->pending()->create(['email' => 'ana@agency.com', 'auth_provider' => 'microsoft']);
    User::factory()->pending()->create(['email' => 'ana@agency.com', 'auth_provider' => 'google']);

    $this->artisan('users:make-admin', ['user' => 'ana@agency.com'])
        ->expectsOutputToContain('Run the command again with the ID')
        ->assertFailed();

    expect(User::query()->whereNotNull('role_id')->count())->toBe(0);
});

test('fails when no user matches', function () {
    $this->artisan('users:make-admin', ['user' => 'nobody@agency.com'])
        ->expectsOutputToContain('The person must sign in once')
        ->assertFailed();
});

test('does nothing for a user who is already an administrator', function () {
    $admin = User::factory()->admin()->create();

    $this->artisan('users:make-admin', ['user' => $admin->email])
        ->expectsOutputToContain('already an active administrator')
        ->assertSuccessful();

    expect(AuditUser::query()->count())->toBe(0);
});
