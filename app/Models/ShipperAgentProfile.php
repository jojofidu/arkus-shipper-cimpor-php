<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Links a SHIPPER_AGENT user to their shipper company. Only SHIPPER_AGENT users have one.
 *
 * @property int $user_id
 * @property int $company_id
 */
#[Fillable(['user_id', 'company_id'])]
class ShipperAgentProfile extends Model
{
    /**
     * The table has no timestamps.
     *
     * @var bool
     */
    public $timestamps = false;

    /**
     * The user ID is the primary key: a user has at most one profile.
     *
     * @var string
     */
    protected $primaryKey = 'user_id';

    /**
     * The primary key is not auto-incrementing.
     *
     * @var bool
     */
    public $incrementing = false;

    /**
     * The agent.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The company the agent works for.
     *
     * @return BelongsTo<ShipperCompany, $this>
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(ShipperCompany::class, 'company_id');
    }
}
