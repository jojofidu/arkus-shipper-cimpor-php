<?php

use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;

beforeEach(function () {
    config([
        'services.microsoft.client_id' => 'microsoft-client-id',
        'services.microsoft.client_secret' => 'microsoft-client-secret',
        'services.microsoft.allowed_organisations' => [],
        'services.google.client_id' => 'google-client-id',
        'services.google.client_secret' => 'google-client-secret',
        'services.google.allowed_organisations' => [],
    ]);

    Http::preventStrayRequests();
});

test('the redirect route sends the user to the provider', function (string $provider) {
    Socialite::fake($provider);

    $this->get(route('auth.redirect', $provider))->assertRedirect();
})->with(['microsoft', 'google']);

test('the Google redirect asks for permission to read the phone number', function () {
    $location = $this->get(route('auth.redirect', 'google'))->headers->get('Location');

    expect(urldecode($location))->toContain('https://www.googleapis.com/auth/user.phonenumbers.read');
});

test('unknown or unconfigured providers answer 404', function () {
    config(['services.google.client_id' => null]);

    $this->get(route('auth.redirect', 'github'))->assertNotFound();
    $this->get(route('auth.redirect', 'google'))->assertNotFound();
    $this->get(route('auth.callback', 'google'))->assertNotFound();
});

test('a first sign-in creates a pending user and signs them in', function () {
    Socialite::fake('microsoft', SocialiteUser::fake([
        'id' => 'ms-object-id',
        'name' => 'Ana Silva',
        'email' => 'ana@agency.onmicrosoft.com',
        'mail' => 'ana@agency.com',
        'mobilePhone' => '+351 900 000 000',
    ]));

    $this->get(route('auth.callback', 'microsoft'))
        ->assertRedirect(route('account.pending'));

    $user = User::query()->sole();
    $this->assertAuthenticatedAs($user);
    expect($user->status)->toBe(UserStatus::Pending)
        ->and($user->auth_provider)->toBe('microsoft')
        ->and($user->auth_provider_identity_id)->toBe('ms-object-id')
        ->and($user->email)->toBe('ana@agency.com')
        ->and($user->phone)->toBe('+351 900 000 000')
        ->and($user->last_login_at)->not->toBeNull();
});

test('a returning user keeps their status and gets their profile refreshed', function () {
    $user = User::factory()->create([
        'auth_provider' => 'google',
        'auth_provider_identity_id' => 'google-sub',
        'name' => 'Old Name',
        'phone' => '+351 911 111 111',
    ]);

    Socialite::fake('google', SocialiteUser::fake([
        'id' => 'google-sub',
        'name' => 'New Name',
        'email' => 'new@example.com',
        'email_verified' => true,
    ]));

    $this->get(route('auth.callback', 'google'))
        ->assertRedirect(route('my-account'));

    $this->assertAuthenticatedAs($user);
    expect(User::query()->count())->toBe(1)
        ->and($user->fresh())
        ->status->toBe(UserStatus::Active)
        ->name->toBe('New Name')
        ->email->toBe('new@example.com')
        ->phone->toBe('+351 911 111 111');
});

test('the same identity id from another provider is a different user', function () {
    User::factory()->create(['auth_provider' => 'microsoft', 'auth_provider_identity_id' => 'shared-id']);

    Socialite::fake('google', SocialiteUser::fake(['id' => 'shared-id', 'email_verified' => true]));

    $this->get(route('auth.callback', 'google'))->assertRedirect(route('account.pending'));

    expect(User::query()->count())->toBe(2);
});

test('a blocked user lands on the blocked page', function () {
    User::factory()->blocked()->create(['auth_provider' => 'google', 'auth_provider_identity_id' => 'google-sub']);

    Socialite::fake('google', SocialiteUser::fake(['id' => 'google-sub', 'email_verified' => true]));

    $this->get(route('auth.callback', 'google'))->assertRedirect(route('account.blocked'));
});

test('a cancelled sign-in returns to the login page with a message', function () {
    $this->get(route('auth.callback', ['provider' => 'microsoft', 'error' => 'access_denied']))
        ->assertRedirect(route('login'))
        ->assertSessionHas('error', 'Sign-in was cancelled.');

    $this->assertGuest();
});

test('a failed provider exchange returns to the login page with a message', function () {
    $this->get(route('auth.callback', ['provider' => 'google', 'code' => 'x', 'state' => 'forged']))
        ->assertRedirect(route('login'))
        ->assertSessionHas('error');

    $this->assertGuest();
    expect(User::query()->count())->toBe(0);
});

test('the organisation allowlist only lets listed organisations in', function (string $provider, array $raw, bool $isAllowed) {
    config([
        'services.microsoft.allowed_organisations' => ['11111111-aaaa-bbbb-cccc-000000000000'],
        'services.google.allowed_organisations' => ['cimpor.com'],
    ]);

    Socialite::fake($provider, SocialiteUser::fake(['id' => 'identity', ...$raw]));

    $response = $this->get(route('auth.callback', $provider));

    if ($isAllowed) {
        $response->assertRedirect(route('account.pending'));
        $this->assertAuthenticated();
    } else {
        $response->assertRedirect(route('login'))->assertSessionHas('error');
        $this->assertGuest();
        expect(User::query()->count())->toBe(0);
    }
})->with([
    'listed Microsoft tenant' => ['microsoft', ['tenant' => ['id' => '11111111-AAAA-bbbb-cccc-000000000000']], true],
    'other Microsoft tenant' => ['microsoft', ['tenant' => ['id' => '99999999-aaaa-bbbb-cccc-000000000000']], false],
    'personal Microsoft account' => ['microsoft', ['tenant' => null], false],
    'listed Google domain' => ['google', ['hd' => 'cimpor.com', 'email_verified' => true], true],
    'other Google domain' => ['google', ['hd' => 'other.com', 'email_verified' => true], false],
    'personal Google account' => ['google', ['email_verified' => true], false],
]);

test('Google accounts without a verified email cannot sign in', function (array $raw) {
    Socialite::fake('google', SocialiteUser::fake(['id' => 'google-sub', ...$raw]));

    $this->get(route('auth.callback', 'google'))
        ->assertRedirect(route('login'))
        ->assertSessionHas('error');

    $this->assertGuest();
    expect(User::query()->count())->toBe(0);
})->with([
    'unverified' => [['email_verified' => false]],
    'not reported' => [[]],
]);

test('the Google phone number is read from the People API when the user allows it', function () {
    Http::fake([
        'people.googleapis.com/*' => Http::response(['phoneNumbers' => [
            ['value' => '912 222 222', 'canonicalForm' => '+351912222222'],
            ['value' => '913 333 333', 'canonicalForm' => '+351913333333', 'metadata' => ['primary' => true]],
        ]]),
    ]);

    Socialite::fake('google', SocialiteUser::fake([
        'id' => 'google-sub',
        'email_verified' => true,
        'token' => 'google-access-token',
        'approvedScopes' => ['openid', 'https://www.googleapis.com/auth/user.phonenumbers.read'],
    ]));

    $this->get(route('auth.callback', 'google'))->assertRedirect(route('account.pending'));

    expect(User::query()->sole()->phone)->toBe('+351913333333');
    Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'Bearer google-access-token')
        && str_starts_with($request->url(), 'https://people.googleapis.com/v1/people/me'));
});

test('the People API is not called when the user did not grant the phone permission', function () {
    Http::fake();

    Socialite::fake('google', SocialiteUser::fake(['id' => 'google-sub', 'email_verified' => true, 'approvedScopes' => ['openid']]));

    $this->get(route('auth.callback', 'google'))->assertRedirect(route('account.pending'));

    Http::assertNothingSent();
    expect(User::query()->sole()->phone)->toBeNull();
});

test('a People API failure does not block sign-in', function () {
    Http::fake(['people.googleapis.com/*' => Http::response(status: 403)]);

    Socialite::fake('google', SocialiteUser::fake([
        'id' => 'google-sub',
        'email_verified' => true,
        'approvedScopes' => ['https://www.googleapis.com/auth/user.phonenumbers.read'],
    ]));

    $this->get(route('auth.callback', 'google'))->assertRedirect(route('account.pending'));

    $this->assertAuthenticated();
    expect(User::query()->sole()->phone)->toBeNull();
});
