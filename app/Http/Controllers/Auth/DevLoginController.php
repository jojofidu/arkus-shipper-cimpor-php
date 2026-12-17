<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\ShipperAgentProfile;
use App\Models\ShipperCompany;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Local-development shortcut that signs in as a fake user with the chosen status (and role, for
 * active users), bypassing the Microsoft / Google sign-in. It answers 404 outside the local environment.
 *
 * There is one dev user per status (and per role when active). Each sign-in resets that user to the
 * requested status and role, so changes made on the Manage Users page do not stick to the dev users.
 */
class DevLoginController extends Controller
{
    /**
     * Sign in as the development user for the requested status and role.
     */
    public function __invoke(Request $request): RedirectResponse
    {
        abort_unless(app()->isLocal(), 404);

        $validated = $request->validate([
            'status' => ['required', Rule::enum(UserStatus::class)],
            'role' => [Rule::requiredIf($request->input('status') === UserStatus::Active->value), 'nullable', Rule::enum(UserRole::class)],
        ]);

        $status = UserStatus::from($validated['status']);
        $role = $status === UserStatus::Active ? UserRole::from($validated['role']) : null;
        $company = $role?->requiresShipperCompany() ? $this->firstShipperCompany() : null;

        $label = strtolower($role->value ?? $status->value);

        $user = DB::transaction(function () use ($status, $role, $company, $label): User {
            $user = User::query()->firstOrNew(
                ['auth_provider' => 'dev', 'auth_provider_identity_id' => "dev-{$label}"],
                ['name' => 'Dev '.ucwords(str_replace('_', ' ', $label)).' User', 'email' => "dev.{$label}@arkus.test"],
            );

            $user->forceFill([
                'status' => $status,
                'role_id' => $role !== null ? Role::for($role)->id : null,
                'last_login_at' => now(),
            ])->save();

            if ($company !== null) {
                ShipperAgentProfile::query()->updateOrCreate(['user_id' => $user->id], ['company_id' => $company->id]);
            }

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route($user->status->homeRouteName());
    }

    /**
     * The company the dev shipper agent works for: the first seeded one.
     *
     * @throws ValidationException
     */
    private function firstShipperCompany(): ShipperCompany
    {
        return ShipperCompany::query()->orderBy('id')->first()
            ?? throw ValidationException::withMessages(['role' => __('There is no shipper company yet. Run "php artisan db:seed" first.')]);
    }
}
