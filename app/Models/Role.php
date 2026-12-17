<?php

namespace App\Models;

use App\Enums\UserRole;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A row for each App\Enums\UserRole, inserted by the roles migration. Roles are never edited in the app.
 *
 * @property int $id
 * @property UserRole $code
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
class Role extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'code' => UserRole::class,
        ];
    }

    /**
     * The role row for the given role.
     */
    public static function for(UserRole $role): self
    {
        return self::query()->where('code', $role)->sole();
    }

    /**
     * The users with this role.
     *
     * @return HasMany<User, $this>
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
