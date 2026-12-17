<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\ShipperCompanyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A shipping agency that handles port calls. Its agents (SHIPPER_AGENT users) only see its SOFs.
 *
 * @property int $id
 * @property bool $is_active
 * @property string $name
 * @property string|null $tax_number
 * @property int|null $head_office_region_id
 * @property string|null $head_office_address
 * @property string|null $email
 * @property string|null $phone
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['is_active', 'name', 'tax_number', 'head_office_region_id', 'head_office_address', 'email', 'phone'])]
class ShipperCompany extends Model
{
    /** @use HasFactory<ShipperCompanyFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * Only companies that new agents may be assigned to.
     *
     * @param  Builder<self>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * The region of the company's head office.
     *
     * @return BelongsTo<Region, $this>
     */
    public function headOfficeRegion(): BelongsTo
    {
        return $this->belongsTo(Region::class, 'head_office_region_id');
    }

    /**
     * The agent profiles of the users working for this company.
     *
     * @return HasMany<ShipperAgentProfile, $this>
     */
    public function agentProfiles(): HasMany
    {
        return $this->hasMany(ShipperAgentProfile::class, 'company_id');
    }
}
