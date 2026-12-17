<?php

namespace Database\Seeders;

use App\Models\Country;
use App\Models\Region;
use App\Models\ShipperCompany;
use Illuminate\Database\Seeder;

/**
 * Placeholder shipper companies (and the geography they need) until the real list is available.
 * Safe to run more than once.
 */
class ShipperCompanySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $portugal = Country::query()->firstOrCreate(
            ['iso2_code' => 'PT'],
            ['name' => 'Portugal', 'iso3_code' => 'PRT'],
        );

        $regions = collect(['Lisboa', 'Setúbal', 'Porto'])->mapWithKeys(fn (string $name): array => [
            $name => Region::query()->firstOrCreate(['country_id' => $portugal->id, 'name' => $name]),
        ]);

        $companies = [
            ['name' => 'Placeholder Shipping Agency A', 'region' => 'Lisboa'],
            ['name' => 'Placeholder Shipping Agency B', 'region' => 'Setúbal'],
            ['name' => 'Placeholder Shipping Agency C', 'region' => 'Porto'],
        ];

        foreach ($companies as $company) {
            ShipperCompany::query()->firstOrCreate(
                ['name' => $company['name']],
                ['is_active' => true, 'head_office_region_id' => $regions[$company['region']]->id],
            );
        }
    }
}
