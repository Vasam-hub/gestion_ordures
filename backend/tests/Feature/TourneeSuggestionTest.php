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
 * GET /api/tournees/suggestion?zone_id={id} (US-28).
 */
class TourneeSuggestionTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(RoleUtilisateur $role): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role, 'actif' => true])->save();

        return $user;
    }

    private function makeSignalement(Zone $zone, User $citoyen, StatutSignalement $statut, ?float $lat = null, ?float $lon = null): Signalement
    {
        $signalement = new Signalement();
        $signalement->zone_id = $zone->id;
        $signalement->citoyen_id = $citoyen->id;
        $signalement->description = 'Signalement de test';
        $signalement->statut = $statut;
        $signalement->latitude = $lat;
        $signalement->longitude = $lon;
        $signalement->save();

        return $signalement;
    }

    public function test_collecteur_affecte_voit_l_itineraire(): void
    {
        $zone = Zone::factory()->create();
        $collecteur = $this->makeUser(RoleUtilisateur::Collecteur);
        $collecteur->zones()->attach($zone->id);
        $citoyen = $this->makeUser(RoleUtilisateur::Citoyen);

        $this->makeSignalement($zone, $citoyen, StatutSignalement::EnAttente, 6.3703, 2.3912);

        Sanctum::actingAs($collecteur);

        $response = $this->getJson("/api/tournees/suggestion?zone_id={$zone->id}");

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => [
                'zone' => ['id', 'nom'],
                'ordre_visite',
                'distance_totale_km',
                'temps_estime_total_min',
                'signalements_sans_coordonnees',
            ],
        ]);
    }

    public function test_collecteur_non_affecte_recoit_403(): void
    {
        $zone = Zone::factory()->create();
        $autreZone = Zone::factory()->create();
        $collecteur = $this->makeUser(RoleUtilisateur::Collecteur);
        $collecteur->zones()->attach($autreZone->id);

        Sanctum::actingAs($collecteur);

        $this->getJson("/api/tournees/suggestion?zone_id={$zone->id}")->assertStatus(403);
    }

    public function test_citoyen_recoit_403(): void
    {
        $zone = Zone::factory()->create();
        $citoyen = $this->makeUser(RoleUtilisateur::Citoyen);

        Sanctum::actingAs($citoyen);

        $this->getJson("/api/tournees/suggestion?zone_id={$zone->id}")->assertStatus(403);
    }

    public function test_gestionnaire_voit_toute_zone(): void
    {
        $zone = Zone::factory()->create();
        $gestionnaire = $this->makeUser(RoleUtilisateur::Gestionnaire);

        Sanctum::actingAs($gestionnaire);

        $this->getJson("/api/tournees/suggestion?zone_id={$zone->id}")->assertStatus(200);
    }

    public function test_invite_recoit_401(): void
    {
        $zone = Zone::factory()->create();

        $this->getJson("/api/tournees/suggestion?zone_id={$zone->id}")->assertStatus(401);
    }

    public function test_zone_inexistante_recoit_404(): void
    {
        $gestionnaire = $this->makeUser(RoleUtilisateur::Gestionnaire);

        Sanctum::actingAs($gestionnaire);

        $this->getJson('/api/tournees/suggestion?zone_id=99999')->assertStatus(404);
    }

    public function test_zone_id_manquant_recoit_422(): void
    {
        $gestionnaire = $this->makeUser(RoleUtilisateur::Gestionnaire);

        Sanctum::actingAs($gestionnaire);

        $this->getJson('/api/tournees/suggestion')->assertStatus(422);
    }

    public function test_zone_sans_signalement_renvoie_ordre_vide(): void
    {
        $zone = Zone::factory()->create();
        $gestionnaire = $this->makeUser(RoleUtilisateur::Gestionnaire);

        Sanctum::actingAs($gestionnaire);

        $response = $this->getJson("/api/tournees/suggestion?zone_id={$zone->id}");

        $response->assertStatus(200);
        $response->assertJsonPath('data.ordre_visite', []);
        $response->assertJsonPath('data.distance_totale_km', 0);
    }

    public function test_signalements_collectes_sont_exclus(): void
    {
        $zone = Zone::factory()->create();
        $citoyen = $this->makeUser(RoleUtilisateur::Citoyen);
        $gestionnaire = $this->makeUser(RoleUtilisateur::Gestionnaire);

        $this->makeSignalement($zone, $citoyen, StatutSignalement::Collecte, 6.3703, 2.3912);

        Sanctum::actingAs($gestionnaire);

        $response = $this->getJson("/api/tournees/suggestion?zone_id={$zone->id}");

        $response->assertStatus(200);
        $response->assertJsonPath('data.ordre_visite', []);
    }

    public function test_signalements_sans_coordonnees_sont_separes(): void
    {
        $zone = Zone::factory()->create();
        $citoyen = $this->makeUser(RoleUtilisateur::Citoyen);
        $gestionnaire = $this->makeUser(RoleUtilisateur::Gestionnaire);

        $this->makeSignalement($zone, $citoyen, StatutSignalement::EnAttente, 6.3703, 2.3912);
        $this->makeSignalement($zone, $citoyen, StatutSignalement::EnAttente, null, null);

        Sanctum::actingAs($gestionnaire);

        $response = $this->getJson("/api/tournees/suggestion?zone_id={$zone->id}");

        $response->assertStatus(200);
        $response->assertJsonCount(1, 'data.ordre_visite');
        $response->assertJsonCount(1, 'data.signalements_sans_coordonnees');
    }
}
