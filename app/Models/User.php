<?php

namespace App\Models;

use App\Enums\AuthProvider;
use App\Enums\UserStatus;
use Carbon\CarbonImmutable;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

/**
 * Users authenticate only through an external identity provider (Microsoft / Google),
 * so there is no password and no "remember me" token.
 *
 * @property int $id
 * @property UserStatus $status
 * @property string $auth_provider
 * @property string $auth_provider_identity_id
 * @property string|null $email
 * @property string|null $name
 * @property string|null $phone
 * @property CarbonImmutable|null $last_login_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['status', 'auth_provider', 'auth_provider_identity_id', 'email', 'name', 'phone', 'last_login_at'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Disable "remember me" tokens: the users table has no remember_token column.
     *
     * @var string
     */
    protected $rememberTokenName = '';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => UserStatus::class,
            'last_login_at' => 'datetime',
        ];
    }

    /**
     * Whether the user may use the application.
     */
    public function isActive(): bool
    {
        return $this->status === UserStatus::Active;
    }

    /**
     * The identity provider the user signs in with, or null for local development users.
     */
    public function authProvider(): ?AuthProvider
    {
        return AuthProvider::tryFrom($this->auth_provider);
    }

    /**
     * The name to show in the UI, falling back to the email when the provider gave no name.
     */
    public function displayName(): string
    {
        return $this->name ?? $this->email ?? __('Unknown user');
    }

    /**
     * Get the user's initials
     */
    public function initials(): string
    {
        $initials = Str::initials($this->displayName(), true);

        return Str::length($initials) > 1
            ? Str::substr($initials, 0, 1).Str::substr($initials, -1)
            : $initials;
    }
}
