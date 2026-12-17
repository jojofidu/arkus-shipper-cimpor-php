<?php

namespace App\Models;

use App\Enums\UserAuditAction;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One administrative action on one user account (activation, blocking, unblocking).
 * Entries are only ever added, never changed.
 *
 * @property int $id
 * @property int $user_id
 * @property int|null $performed_by_user_id
 * @property UserAuditAction $action
 * @property string|null $remark
 * @property CarbonImmutable $created_at
 */
#[Fillable(['user_id', 'performed_by_user_id', 'action', 'remark'])]
class AuditUser extends Model
{
    /**
     * Audit entries are never updated, so there is no updated_at column.
     */
    public const UPDATED_AT = null;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'action' => UserAuditAction::class,
        ];
    }

    /**
     * The user the action was performed on.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The administrator who performed the action, or null for a system action (e.g. the command line).
     *
     * @return BelongsTo<User, $this>
     */
    public function performedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'performed_by_user_id');
    }
}
