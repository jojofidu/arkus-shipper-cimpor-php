<?php

namespace App\Http\Controllers\Auth;

use App\Enums\AuthProvider;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as ProviderUser;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirectResponse;
use Throwable;
use UnexpectedValueException;

/**
 * Signs users in through Microsoft or Google. The first sign-in creates a PENDING user;
 * an administrator must approve them before they can use the application.
 */
class SocialiteController extends Controller
{
    /**
     * The Google scope that lets us read the user's phone numbers (see the "scopes" in config/services.php).
     */
    private const GOOGLE_PHONE_SCOPE = 'https://www.googleapis.com/auth/user.phonenumbers.read';

    /**
     * Send the user to the provider's sign-in page.
     */
    public function redirect(AuthProvider $provider): SymfonyRedirectResponse
    {
        abort_unless($provider->isConfigured(), 404);

        return Socialite::driver($provider->value)->redirect();
    }

    /**
     * Handle the provider's answer: find or create the user, refresh their profile and sign them in.
     */
    public function callback(Request $request, AuthProvider $provider): RedirectResponse
    {
        abort_unless($provider->isConfigured(), 404);

        if ($request->has('error')) {
            return $this->failed(__('Sign-in was cancelled.'));
        }

        try {
            $providerUser = Socialite::driver($provider->value)->user();

            if (! $providerUser instanceof ProviderUser) {
                throw new UnexpectedValueException("The {$provider->value} driver returned an unexpected user type.");
            }
        } catch (Throwable $exception) {
            report($exception);

            return $this->failed(__('We could not sign you in with :provider. Please try again.', ['provider' => $provider->label()]));
        }

        if (! $provider->allowsOrganisation($this->organisationOf($provider, $providerUser))) {
            return $this->failed(__('Your organisation is not allowed to use Arkus. Please contact an administrator.'));
        }

        if ($provider === AuthProvider::Google && ($providerUser->getRaw()['email_verified'] ?? false) !== true) {
            return $this->failed(__('Your Google account\'s email address is not verified. Please verify it with Google and try again.'));
        }

        $user = User::query()->firstOrNew([
            'auth_provider' => $provider->value,
            'auth_provider_identity_id' => (string) $providerUser->getId(),
        ]);

        if (! $user->exists) {
            $user->status = UserStatus::Pending;
        }

        $user->fill(array_filter($this->profileOf($provider, $providerUser), filled(...)));
        $user->last_login_at = now();
        $user->save();

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route($user->status->homeRouteName());
    }

    /**
     * The organisation the account belongs to: the Microsoft tenant ID or the Google Workspace domain.
     * Personal accounts have none.
     */
    private function organisationOf(AuthProvider $provider, ProviderUser $providerUser): ?string
    {
        $raw = $providerUser->getRaw();

        return match ($provider) {
            AuthProvider::Microsoft => $raw['tenant']['id'] ?? null,
            AuthProvider::Google => $raw['hd'] ?? null,
        };
    }

    /**
     * The profile details the provider shares, refreshed on every sign-in.
     *
     * @return array{name: ?string, email: ?string, phone: ?string}
     */
    private function profileOf(AuthProvider $provider, ProviderUser $providerUser): array
    {
        $raw = $providerUser->getRaw();

        return [
            'name' => $providerUser->getName(),
            'email' => match ($provider) {
                AuthProvider::Microsoft => $raw['mail'] ?? $providerUser->getEmail(),
                AuthProvider::Google => $providerUser->getEmail(),
            },
            'phone' => match ($provider) {
                AuthProvider::Microsoft => $raw['mobilePhone'] ?? $raw['businessPhones'][0] ?? null,
                AuthProvider::Google => $this->googlePhoneNumber($providerUser),
            },
        ];
    }

    /**
     * The user's primary phone number from the Google People API, in international format when Google knows it.
     * Null when the user did not grant the phone scope, has no phone on their profile, or the API cannot be reached:
     * a missing phone number never blocks sign-in.
     */
    private function googlePhoneNumber(ProviderUser $providerUser): ?string
    {
        if (! in_array(self::GOOGLE_PHONE_SCOPE, $providerUser->approvedScopes, true)) {
            return null;
        }

        try {
            $response = Http::withToken($providerUser->token)
                ->timeout(5)
                ->get('https://people.googleapis.com/v1/people/me', ['personFields' => 'phoneNumbers']);
        } catch (ConnectionException $exception) {
            report($exception);

            return null;
        }

        if ($response->failed()) {
            report($response->toException());

            return null;
        }

        /** @var list<array{value?: string, canonicalForm?: string, metadata?: array{primary?: bool}}> $phoneNumbers */
        $phoneNumbers = $response->json('phoneNumbers', []);

        $phoneNumber = collect($phoneNumbers)->firstWhere('metadata.primary', true) ?? $phoneNumbers[0] ?? null;

        return $phoneNumber['canonicalForm'] ?? $phoneNumber['value'] ?? null;
    }

    /**
     * Return to the login page with an error message.
     */
    private function failed(string $message): RedirectResponse
    {
        return redirect()->route('login')->with('error', $message);
    }
}
