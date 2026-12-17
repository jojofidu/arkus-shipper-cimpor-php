<?php

namespace App\Models;

use App\Enums\AuthProvider;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use Carbon\CarbonImmutable;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

/**
 * Users authenticate only through an external identity provider (Microsoft / Google),
 * so there is no password and no "remember me" token.
 *
 * The role and shipper company are not mass assignable: only the user-management actions set them.
 *
 * @property int $id
 * @property UserStatus $status
 * @property int|null $role_id
 * @property string $auth_provider
 * @property string $auth_provider_identity_id
 * @property string|null $email
 * @property string|null $name
 * @property string|null $phone
 * @property CarbonImmutable|null $last_login_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Role|null $role
 * @property-read ShipperAgentProfile|null $shipperAgentProfile
 * @property-read ShipperCompany|null $shipperCompany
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
     * The user's role; null while they are pending approval.
     *
     * @return BelongsTo<Role, $this>
     */
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    /**
     * The link to the user's shipper company (SHIPPER_AGENT users only).
     *
     * @return HasOne<ShipperAgentProfile, $this>
     */
    public function shipperAgentProfile(): HasOne
    {
        return $this->hasOne(ShipperAgentProfile::class);
    }

    /**
     * The shipper company the user works for (SHIPPER_AGENT users only).
     *
     * @return HasOneThrough<ShipperCompany, ShipperAgentProfile, $this>
     */
    public function shipperCompany(): HasOneThrough
    {
        return $this->hasOneThrough(ShipperCompany::class, ShipperAgentProfile::class, 'user_id', 'id', 'id', 'company_id');
    }

    /**
     * The administrative actions performed on this user.
     *
     * @return HasMany<AuditUser, $this>
     */
    public function auditEntries(): HasMany
    {
        return $this->hasMany(AuditUser::class);
    }

    /**
     * Whether the user may use the application.
     */
    public function isActive(): bool
    {
        return $this->status === UserStatus::Active;
    }

    /**
     * The user's role, or null while they are pending approval.
     */
    public function userRole(): ?UserRole
    {
        return $this->role?->code;
    }

    /**
     * Whether the user is an active administrator.
     */
    public function isAdmin(): bool
    {
        return $this->isActive() && $this->userRole() === UserRole::Admin;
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
