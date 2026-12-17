<?php

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

test('the database rejects an unknown user status', function () {
    $user = User::factory()->create();

    DB::table('users')->where('id', $user->id)->update(['status' => 'SUPERUSER']);
})->throws(QueryException::class);

test('new users start as pending when no status is given', function () {
    DB::table('users')->insert(['auth_provider' => 'google', 'auth_provider_identity_id' => 'abc']);

    expect(User::query()->sole()->isActive())->toBeFalse()
        ->and(User::query()->sole()->status->value)->toBe('PENDING');
});

test('the display name falls back to the email when the provider gave no name', function () {
    $user = User::factory()->make(['name' => null, 'email' => 'agent@example.com']);

    expect($user->displayName())->toBe('agent@example.com');
});

test('the database rejects an unknown role code', function () {
    DB::table('roles')->insert(['code' => 'SUPERUSER']);
})->throws(QueryException::class);
