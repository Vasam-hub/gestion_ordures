<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Point d'entrée des seeders de démonstration (Sprint 0).
 *
 * L'ordre est important à cause des clés étrangères :
 * organisations et zones d'abord, puis les utilisateurs
 * (rattachés aux organisations et affectés aux zones),
 * puis les signalements (qui référencent zones et utilisateurs).
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            OrganisationSeeder::class,
            ZoneSeeder::class,
            UserSeeder::class,
            SignalementSeeder::class,
        ]);
    }
}