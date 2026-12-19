<?php

namespace Database\Seeders;

use App\Models\Organisation;
use Illuminate\Database\Seeder;

/**
 * Organisations de démonstration (Sprint 0, D5).
 * - « Mairie de Cotonou » (type mairie) : rattache le gestionnaire et 2 citoyens.
 * - « PME Collecte Plus » (type entreprise) : rattache les collecteurs et 1 citoyen.
 */
class OrganisationSeeder extends Seeder
{
    public function run(): void
    {
        Organisation::create([
            'nom' => 'Mairie de Cotonou',
            'type' => 'mairie',
        ]);

        Organisation::create([
            'nom' => 'PME Collecte Plus',
            'type' => 'entreprise',
        ]);
    }
}