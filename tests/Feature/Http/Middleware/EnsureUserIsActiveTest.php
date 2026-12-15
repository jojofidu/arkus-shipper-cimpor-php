<?php

use App\Enums\UserStatus;
use App\Models\User;

test('guests are redirected to the login page', function (string $routeName) {
    $this->get(route($routeName))->assertRedirect(route('login'));
})->with(['my-account', 'sofs.index', 'users.index']);

test('active users can open the application pages', function (string $routeName) {
    $this->actingAs(User::factory()->create())
        ->get(route($routeName))
        ->assertOk();
})->with(['my-account', 'sofs.index', 'users.index']);

test('pending users are sent to the awaiting approval page', function () {
    $this->actingAs(User::factory()->pending()->create())
        ->get(route('my-account'))
        ->assertRedirect(route('account.pending'));
});

test('blocked users are sent to the blocked page, even with an existing session', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->get(route('my-account'))->assertOk();

    $user->update(['status' => UserStatus::Blocked]);

    $this->get(route('my-account'))->assertRedirect(route('account.blocked'));
});
