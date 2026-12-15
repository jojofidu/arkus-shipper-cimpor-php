<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/**
 * Local-development shortcut that signs in as a fake user with the chosen status,
 * bypassing the Microsoft / Google sign-in. It answers 404 outside the local environment.
 */
class DevLoginController extends Controller
{
    /**
     * Sign in as the development user for the requested status.
     */
    public function __invoke(Request $request): RedirectResponse
    {
        abort_unless(app()->isLocal(), 404);

        $validated = $request->validate([
            'status' => ['required', Rule::enum(UserStatus::class)],
        ]);

        $status = UserStatus::from($validated['status']);
        $label = strtolower($status->value);

        $user = User::query()->firstOrCreate(
            ['auth_provider' => 'dev', 'auth_provider_identity_id' => "dev-{$label}"],
            ['status' => $status, 'name' => 'Dev '.ucfirst($label).' User', 'email' => "dev.{$label}@arkus.test"],
        );

        Auth::login($user);
        $request->session()->regenerate();

        $user->forceFill(['last_login_at' => now()])->save();

        return redirect()->route($user->status->homeRouteName());
    }
}
