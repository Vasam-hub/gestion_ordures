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
 * PATCH /api/signalements/{signalement}/statut (US-05, US-06).
 * Couvre RM-03, RM-04, RM-05, RM-09, RM-10, RM-11.
 */
class SignalementStatutTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(RoleUtilisateur $role, ?Zone $zone = null): User
    {
        $user = User::factory()->create();
        $user->forceFill([
            'role' => $role,
            'actif' => true,
        ])->save();

        if ($zone !== null) {
            $user->zones()->attach($zone->id);
        }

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

    public function test_collecteur_affecte_prend_en_charge(): void
    {
        $zone = Zone::factory()->create();
        $citoyen = $this->makeUser(RoleUtilisateur::Citoyen);
        $collecteur = $this->makeUser(RoleUtilisateur::Collecteur, $zone);
        $signalement = $this->makeSignalement($zone, $citoyen);

        Sanctum::actingAs($collecteur);

        $response = $this->patchJson("/api/signalements/{$signalement->id}/statut", [
            'statut' => 'en_cours',
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('data.statut', 'en_cours');

        $this->assertDatabaseHas('signalements', [
            'id' => $signalement->id,
            'statut' => 'en_cours',
        ]);
    }

    public function test_collecteur_non_affecte_recoit_403(): void
    {
        $zone = Zone::factory()->create();
        $autreZone = Zone::factory()->create();
        $citoyen = $this->makeUser(RoleUtilisateur::Citoyen);
        $collecteur = $this->makeUser(RoleUtilisateur::Collecteur, $autreZone);
        $signalement = $this->makeSignalement($zone, $citoyen);

        Sanctum::actingAs($collecteur);

        $response = $this->patchJson("/api/signalements/{$signalement->id}/statut", [
            'statut' => 'en_cours',
        ]);

        $response->assertStatus(403);
        $this->assertDatabaseHas('signalements', [
            'id' => $signalement->id,
            'statut' => 'en_attente',
        ]);
    }

    public function test_citoyen_recoit_403(): void
    {
        $zone = Zone::factory()->create();
        $citoyen = $this->makeUser(RoleUtilisateur::Citoyen);
        $signalement = $this->makeSignalement($zone, $citoyen);

        Sanctum::actingAs($citoyen);

        $response = $this->patchJson("/api/signalements/{$signalement->id}/statut", [
            'statut' => 'en_cours',
        ]);

        $response->assertStatus(403);
    }

    public function test_gestionnaire_peut_changer_le_statut(): void
    {
        $zone = Zone::factory()->create();
        $citoyen = $this->makeUser(RoleUtilisateur::Citoyen);
        $gestionnaire = $this->makeUser(RoleUtilisateur::Gestionnaire);
        $signalement = $this->makeSignalement($zone, $citoyen);

        Sanctum::actingAs($gestionnaire);

        $response = $this->patchJson("/api/signalements/{$signalement->id}/statut", [
            'statut' => 'en_cours',
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('data.statut', 'en_cours');
    }

    public function test_transition_en_attente_vers_collecte_est_refusee_422(): void
    {
        $zone = Zone::factory()->create();
        $citoyen = $this->makeUser(RoleUtilisateur::Citoyen);
        $collecteur = $this->makeUser(RoleUtilisateur::Collecteur, $zone);
        $signalement = $this->makeSignalement($zone, $citoyen, StatutSignalement::EnAttente);

        Sanctum::actingAs($collecteur);

        $response = $this->patchJson("/api/signalements/{$signalement->id}/statut", [
            'statut' => 'collecte',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['statut']);
        $this->assertDatabaseHas('signalements', [
            'id' => $signalement->id,
            'statut' => 'en_attente',
        ]);
    }

    public function test_sortie_de_collecte_est_refusee_422(): void
    {
        $zone = Zone::factory()->create();
        $citoyen = $this->makeUser(RoleUtilisateur::Citoyen);
        $gestionnaire = $this->makeUser(RoleUtilisateur::Gestionnaire);
        $signalement = $this->makeSignalement($zone, $citoyen, StatutSignalement::Collecte);

        Sanctum::actingAs($gestionnaire);

        $response = $this->patchJson("/api/signalements/{$signalement->id}/statut", [
            'statut' => 'en_cours',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['statut']);
        $this->assertDatabaseHas('signalements', [
            'id' => $signalement->id,
            'statut' => 'collecte',
        ]);
    }

    public function test_passage_a_collecte_renseigne_collecte_par_et_collecte_at(): void
    {
        $zone = Zone::factory()->create();
        $citoyen = $this->makeUser(RoleUtilisateur::Citoyen);
        $collecteur = $this->makeUser(RoleUtilisateur::Collecteur, $zone);
        $signalement = $this->makeSignalement($zone, $citoyen, StatutSignalement::EnCours);

        Sanctum::actingAs($collecteur);

        $response = $this->patchJson("/api/signalements/{$signalement->id}/statut", [
            'statut' => 'collecte',
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('data.statut', 'collecte');

        $signalement->refresh();
        $this->assertSame($collecteur->id, $signalement->collecte_par);
        $this->assertNotNull($signalement->collecte_at);
    }

    public function test_collecte_par_et_collecte_at_dans_le_body_sont_ignores(): void
    {
        $zone = Zone::factory()->create();
        $citoyen = $this->makeUser(RoleUtilisateur::Citoyen);
        $collecteur = $this->makeUser(RoleUtilisateur::Collecteur, $zone);
        $autreUser = $this->makeUser(RoleUtilisateur::Gestionnaire);
        $signalement = $this->makeSignalement($zone, $citoyen, StatutSignalement::EnCours);

        Sanctum::actingAs($collecteur);

        $response = $this->patchJson("/api/signalements/{$signalement->id}/statut", [
            'statut' => 'collecte',
            'collecte_par' => $autreUser->id,
            'collecte_at' => '2020-01-01T00:00:00Z',
        ]);

        $response->assertStatus(200);

        $signalement->refresh();
        // RM-11 : le serveur impose collecte_par et collecte_at, pas le client.
        $this->assertSame($collecteur->id, $signalement->collecte_par);
        $this->assertNotSame('2020-01-01T00:00:00Z', (string) $signalement->collecte_at);
    }

    public function test_transition_en_cours_vers_en_cours_est_refusee_422(): void
    {
        $zone = Zone::factory()->create();
        $citoyen = $this->makeUser(RoleUtilisateur::Citoyen);
        $gestionnaire = $this->makeUser(RoleUtilisateur::Gestionnaire);
        $signalement = $this->makeSignalement($zone, $citoyen, StatutSignalement::EnCours);

        Sanctum::actingAs($gestionnaire);

        $response = $this->patchJson("/api/signalements/{$signalement->id}/statut", [
            'statut' => 'en_cours',
        ]);

        $response->assertStatus(422);
    }

    public function test_statut_manquant_est_refuse_422(): void
    {
        $zone = Zone::factory()->create();
        $citoyen = $this->makeUser(RoleUtilisateur::Citoyen);
        $gestionnaire = $this->makeUser(RoleUtilisateur::Gestionnaire);
        $signalement = $this->makeSignalement($zone, $citoyen);

        Sanctum::actingAs($gestionnaire);

        $response = $this->patchJson("/api/signalements/{$signalement->id}/statut", []);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['statut']);
    }

    public function test_statut_inconnu_est_refuse_422(): void
    {
        $zone = Zone::factory()->create();
        $citoyen = $this->makeUser(RoleUtilisateur::Citoyen);
        $gestionnaire = $this->makeUser(RoleUtilisateur::Gestionnaire);
        $signalement = $this->makeSignalement($zone, $citoyen);

        Sanctum::actingAs($gestionnaire);

        $response = $this->patchJson("/api/signalements/{$signalement->id}/statut", [
            'statut' => 'annule',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['statut']);
    }

    public function test_signalement_inexistant_renvoie_404(): void
    {
        $zone = Zone::factory()->create();
        $gestionnaire = $this->makeUser(RoleUtilisateur::Gestionnaire);

        Sanctum::actingAs($gestionnaire);

        $response = $this->patchJson('/api/signalements/99999/statut', [
            'statut' => 'en_cours',
        ]);

        $response->assertStatus(404);
    }
}
