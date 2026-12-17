<?php

use App\Models\ShipperCompany;
use App\Models\User;

test('my account shows the user details and their sign-in provider', function () {
    $user = User::factory()->create([
        'auth_provider' => 'microsoft',
        'name' => 'Ana Silva',
        'email' => 'ana@agency.com',
        'phone' => '+351912222222',
    ]);

    $this->actingAs($user)
        ->get(route('my-account'))
        ->assertOk()
        ->assertSee('Ana Silva')
        ->assertSee('ana@agency.com')
        ->assertSee('+351912222222')
        ->assertSee('Signed in with Microsoft');
});

test('my account marks missing details as not provided', function () {
    $user = User::factory()->create(['auth_provider' => 'google', 'phone' => null]);

    $this->actingAs($user)
        ->get(route('my-account'))
        ->assertSee('Signed in with Google')
        ->assertSee('Not provided');
});

test('my account shows the company of shipper agents only', function () {
    $company = ShipperCompany::factory()->create(['name' => 'Tagus Agency']);

    $this->actingAs(User::factory()->shipperAgent($company)->create())
        ->get(route('my-account'))
        ->assertSee('Company')
        ->assertSee('Tagus Agency');

    $this->actingAs(User::factory()->create())
        ->get(route('my-account'))
        ->assertDontSee('Company');
});

test('my account labels local development users', function () {
    $user = User::factory()->create(['auth_provider' => 'dev']);

    $this->actingAs($user)
        ->get(route('my-account'))
        ->assertOk()
        ->assertSee('Development sign-in');
});
