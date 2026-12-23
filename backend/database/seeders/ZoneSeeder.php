<?php

namespace Database\Seeders;

use App\Models\Zone;
use Illuminate\Database\Seeder;

/**
 * Zones de collecte prédéfinies (Sprint 0, D6, RM-07 noms uniques).
 * La description est laissée nulle : le doc n'en précise pas.
 */
class ZoneSeeder extends Seeder
{
    public function run(): void
    {
        Zone::create(['nom' => 'Zone A']);
        Zone::create(['nom' => 'Zone B']);
        Zone::create(['nom' => 'Zone C']);
    }
}