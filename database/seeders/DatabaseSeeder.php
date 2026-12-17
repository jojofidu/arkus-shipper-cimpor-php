<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database. Roles are not seeded here: the roles migration inserts them.
     */
    public function run(): void
    {
        $this->call([
            ShipperCompanySeeder::class,
        ]);
    }
}
