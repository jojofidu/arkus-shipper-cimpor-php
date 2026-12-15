<?php

use App\Models\User;

test('pending users see the awaiting approval page', function () {
    $this->actingAs(User::factory()->pending()->create())
        ->get(route('account.pending'))
        ->assertOk()
        ->assertSee('Your account is awaiting approval');
});

test('blocked users see the blocked page', function () {
    $this->actingAs(User::factory()->blocked()->create())
        ->get(route('account.blocked'))
        ->assertOk()
        ->assertSee('Your access has been blocked');
});

test('users are redirected away from a status page that does not match their status', function (string $factoryState, string $routeName, string $expectedRouteName) {
    $user = $factoryState === 'active'
        ? User::factory()->create()
        : User::factory()->{$factoryState}()->create();

    $this->actingAs($user)
        ->get(route($routeName))
        ->assertRedirect(route($expectedRouteName));
})->with([
    'active user on pending page' => ['active', 'account.pending', 'my-account'],
    'active user on blocked page' => ['active', 'account.blocked', 'my-account'],
    'pending user on blocked page' => ['pending', 'account.blocked', 'account.pending'],
    'blocked user on pending page' => ['blocked', 'account.pending', 'account.blocked'],
]);

test('guests are redirected to the login page from status pages', function (string $routeName) {
    $this->get(route($routeName))->assertRedirect(route('login'));
})->with(['account.pending', 'account.blocked']);
