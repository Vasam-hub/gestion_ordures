<?php

namespace Tests\Feature;

use App\Enums\RoleUtilisateur;
use App\Enums\StatutSignalement;
use App\Models\Signalement;
use App\Models\User;
use App\Models\Zone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * GET /api/dashboard/stats (US-07, dashboard.read).
 */
class DashboardStatsTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(RoleUtilisateur $role): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role, 'actif' => true])->save();

        return $user;
    }

    private function makeSignalement(Zone $zone, User $citoyen, StatutSignalement $statut = StatutSignalement::EnAttente): Signalement
    {
        $signalement = new Signalement();
        $signalement->zone_id = $zone->id;
        $signalement->citoyen_id = $citoyen->id;
        $signalement->description = 'Signalement de test';
        $signalement->statut = $statut;
        $signalement->save();

        return $signalement;
    }

    public function test_gestionnaire_voit_les_cinq_indicateurs(): void
    {
        $gestionnaire = $this->makeUser(RoleUtilisateur::Gestionnaire);
        $citoyen = $this->makeUser(RoleUtilisateur::Citoyen);

        $zone1 = Zone::factory()->create(['nom' => 'Zone 1']);
        $zone2 = Zone::factory()->create(['nom' => 'Zone 2']);

        $this->makeSignalement($zone1, $citoyen, StatutSignalement::EnAttente);
        $this->makeSignalement($zone1, $citoyen, StatutSignalement::EnAttente);
        $this->makeSignalement($zone1, $citoyen, StatutSignalement::EnCours);
        $this->makeSignalement($zone2, $citoyen, StatutSignalement::Collecte);

        Sanctum::actingAs($gestionnaire);

        $response = $this->getJson('/api/dashboard/stats');

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => [
                'total',
                'par_statut' => ['en_attente', 'en_cours', 'collecte'],
                'par_zone',
                'derniers',
                'taux_collecte',
            ],
        ]);

        $data = $response->json('data');
        $this->assertSame(4, $data['total']);
        $this->assertSame(2, $data['par_statut']['en_attente']);
        $this->assertSame(1, $data['par_statut']['en_cours']);
        $this->assertSame(1, $data['par_statut']['collecte']);
        $this->assertSame(0.25, $data['taux_collecte']);
        $this->assertCount(2, $data['par_zone']);
        $this->assertCount(4, $data['derniers']);
    }

    public function test_taux_collecte_est_zero_si_total_est_zero(): void
    {
        $gestionnaire = $this->makeUser(RoleUtilisateur::Gestionnaire);

        Sanctum::actingAs($gestionnaire);

        $response = $this->getJson('/api/dashboard/stats');

        $response->assertStatus(200);
        $data = $response->json('data');
        $this->assertSame(0, $data['total']);
       $this->assertEquals(0.0, $data['taux_collecte']);
        $this->assertSame([], $data['par_zone']);
        $this->assertSame([], $data['derniers']);
    }

    public function test_citoyen_recoit_403(): void
    {
        $citoyen = $this->makeUser(RoleUtilisateur::Citoyen);

        Sanctum::actingAs($citoyen);

        $this->getJson('/api/dashboard/stats')->assertStatus(403);
    }

    public function test_collecteur_recoit_403(): void
    {
        $collecteur = $this->makeUser(RoleUtilisateur::Collecteur);

        Sanctum::actingAs($collecteur);

        $this->getJson('/api/dashboard/stats')->assertStatus(403);
    }

    public function test_sans_jeton_renvoie_401(): void
    {
        $this->getJson('/api/dashboard/stats')->assertStatus(401);
    }

    public function test_parametre_organisation_id_est_ignore_silencieusement(): void
    {
        $gestionnaire = $this->makeUser(RoleUtilisateur::Gestionnaire);
        $citoyen = $this->makeUser(RoleUtilisateur::Citoyen);
        $zone = Zone::factory()->create();
        $this->makeSignalement($zone, $citoyen);

        Sanctum::actingAs($gestionnaire);

        $response = $this->getJson('/api/dashboard/stats?organisation_id=1');

        $response->assertStatus(200);
        $this->assertSame(1, $response->json('data.total'));
    }
}
