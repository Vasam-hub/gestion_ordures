<?php

use App\Enums\RoleUtilisateur;
use App\Enums\StatutSignalement;
use App\Models\Signalement;
use App\Models\User;
use App\Models\Zone;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function gestionnaireForDashboardTest(): User
{
    return User::factory()->create([
        'role' => RoleUtilisateur::Gestionnaire,
        'actif' => true,
    ]);
}

function signalementForDashboardTest(
    User $citoyen,
    Zone $zone,
    StatutSignalement $statut,
): Signalement {
    $signalement = new Signalement;
    $signalement->zone_id = $zone->getKey();
    $signalement->citoyen_id = $citoyen->getKey();
    $signalement->description = 'Signalement de test';
    $signalement->statut = $statut;
    $signalement->save();

    return $signalement;
}

test('a gestionnaire sees the dashboard indicators', function () {
    $gestionnaire = gestionnaireForDashboardTest();
    $citoyen = User::factory()->create([
        'role' => RoleUtilisateur::Citoyen,
        'actif' => true,
    ]);
    $zoneA = Zone::create(['nom' => 'Zone A', 'description' => null, 'actif' => true]);
    $zoneB = Zone::create(['nom' => 'Zone B', 'description' => null, 'actif' => true]);

    signalementForDashboardTest($citoyen, $zoneA, StatutSignalement::EnAttente);
    signalementForDashboardTest($citoyen, $zoneA, StatutSignalement::EnCours);
    signalementForDashboardTest($citoyen, $zoneB, StatutSignalement::Collecte);
    signalementForDashboardTest($citoyen, $zoneB, StatutSignalement::Collecte);

    $this->actingAs($gestionnaire)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertViewHas('stats', function (array $stats): bool {
            return $stats['total'] === 4
                && $stats['par_statut']['en_attente'] === 1
                && $stats['par_statut']['en_cours'] === 1
                && $stats['par_statut']['collecte'] === 2
                && $stats['par_zone']->sum('total') === 4
                && $stats['derniers']->count() === 4
                && $stats['taux_collecte'] === 50.0;
        })
        ->assertSee('Total signalements')
        ->assertSee('En attente')
        ->assertSee('En cours')
        ->assertSee('Collecté')
        ->assertSee('Taux de collecte');
});

test('a guest is redirected from the dashboard', function () {
    $this->get(route('dashboard'))
        ->assertRedirect(route('login.show'));
});

test('citizens and collectors cannot access the dashboard', function () {
    foreach ([RoleUtilisateur::Citoyen, RoleUtilisateur::Collecteur] as $role) {
        $user = User::factory()->create([
            'role' => $role,
            'actif' => true,
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertForbidden();
    }
});
