<?php

namespace Tests\Feature;

use App\Enums\RoleUtilisateur;
use App\Enums\StatutSignalement;
use App\Models\Organisation;
use App\Models\Signalement;
use App\Models\User;
use App\Models\Zone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * /api/users (US-24, US-25, US-26, US-12, RM-21, RM-22).
 */
class UserTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(RoleUtilisateur $role, bool $actif = true): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role, 'actif' => $actif])->save();

        return $user;
    }

    private function makeZone(string $nom): Zone
    {
        return Zone::factory()->create(['nom' => $nom]);
    }

    // ─── GET /api/users ─────────────────────────────────────────────────

    public function test_gestionnaire_peut_lister_les_comptes(): void
    {
        $gestionnaire = $this->makeUser(RoleUtilisateur::Gestionnaire);
        $this->makeUser(RoleUtilisateur::Collecteur);
        $this->makeUser(RoleUtilisateur::Citoyen);

        Sanctum::actingAs($gestionnaire);

        $response = $this->getJson('/api/users');

        $response->assertStatus(200);
        $response->assertJsonCount(3, 'data');
    }

    public function test_citoyen_ne_peut_pas_lister_les_comptes(): void
    {
        $citoyen = $this->makeUser(RoleUtilisateur::Citoyen);

        Sanctum::actingAs($citoyen);

        $this->getJson('/api/users')->assertStatus(403);
    }

    public function test_collecteur_ne_peut_pas_lister_les_comptes(): void
    {
        $collecteur = $this->makeUser(RoleUtilisateur::Collecteur);

        Sanctum::actingAs($collecteur);

        $this->getJson('/api/users')->assertStatus(403);
    }

    public function test_filtre_role_retourne_seulement_les_collecteurs(): void
    {
        $gestionnaire = $this->makeUser(RoleUtilisateur::Gestionnaire);
        $this->makeUser(RoleUtilisateur::Collecteur);
        $this->makeUser(RoleUtilisateur::Collecteur);
        $this->makeUser(RoleUtilisateur::Citoyen);

        Sanctum::actingAs($gestionnaire);

        $response = $this->getJson('/api/users?role=collecteur');

        $response->assertStatus(200);
        $response->assertJsonCount(2, 'data');
    }

    public function test_filtre_actif_retourne_seulement_les_inactifs(): void
    {
        $gestionnaire = $this->makeUser(RoleUtilisateur::Gestionnaire);
        $this->makeUser(RoleUtilisateur::Collecteur, actif: true);
        $this->makeUser(RoleUtilisateur::Collecteur, actif: false);

        Sanctum::actingAs($gestionnaire);

        $response = $this->getJson('/api/users?actif=false');

        $response->assertStatus(200);
        $response->assertJsonCount(1, 'data');
    }

    public function test_collecteur_expose_ses_zones_dans_la_liste(): void
    {
        $gestionnaire = $this->makeUser(RoleUtilisateur::Gestionnaire);
        $collecteur = $this->makeUser(RoleUtilisateur::Collecteur);
        $zone = $this->makeZone('Zone Test');
        $collecteur->zones()->attach($zone->id);

        Sanctum::actingAs($gestionnaire);

        $response = $this->getJson('/api/users');

        $response->assertStatus(200);
        $collecteurData = collect($response->json('data'))->firstWhere('id', $collecteur->id);
        $this->assertCount(1, $collecteurData['zones']);
        $this->assertSame('Zone Test', $collecteurData['zones'][0]['nom']);
    }

    public function test_gestionnaire_a_zones_vide(): void
    {
        $gestionnaire = $this->makeUser(RoleUtilisateur::Gestionnaire);
        $autreGestionnaire = $this->makeUser(RoleUtilisateur::Gestionnaire);

        Sanctum::actingAs($gestionnaire);

        $response = $this->getJson('/api/users');

        $response->assertStatus(200);
        $data = collect($response->json('data'))->firstWhere('id', $autreGestionnaire->id);
        $this->assertSame([], $data['zones']);
    }

    // ─── POST /api/users ────────────────────────────────────────────────

    public function test_gestionnaire_cree_un_collecteur_avec_deux_zones(): void
    {
        $gestionnaire = $this->makeUser(RoleUtilisateur::Gestionnaire);
        $zone1 = $this->makeZone('Zone 1');
        $zone2 = $this->makeZone('Zone 2');

        Sanctum::actingAs($gestionnaire);

        $response = $this->postJson('/api/users', [
            'name' => 'Collecteur Test',
            'email' => 'collecteur_test@test.com',
            'password' => 'password',
            'role' => 'collecteur',
            'zone_ids' => [$zone1->id, $zone2->id],
        ]);

        $response->assertStatus(201);
        $response->assertJsonPath('data.role', 'collecteur');
        $response->assertJsonPath('data.actif', true);

        $userId = $response->json('data.id');
        $this->assertDatabaseHas('users', [
            'id' => $userId,
            'role' => 'collecteur',
            'actif' => true,
        ]);
        $this->assertDatabaseCount('zone_collecteur', 2);
    }

    public function test_gestionnaire_cree_un_gestionnaire(): void
    {
        $gestionnaire = $this->makeUser(RoleUtilisateur::Gestionnaire);

        Sanctum::actingAs($gestionnaire);

        $response = $this->postJson('/api/users', [
            'name' => 'Second Gestionnaire',
            'email' => 'second_gestionnaire@test.com',
            'password' => 'password',
            'role' => 'gestionnaire',
        ]);

        $response->assertStatus(201);
        $response->assertJsonPath('data.role', 'gestionnaire');
        $response->assertJsonPath('data.actif', true);
    }

    public function test_creation_collecteur_avec_zone_inexistante_rollback(): void
    {
        $gestionnaire = $this->makeUser(RoleUtilisateur::Gestionnaire);
        $zone = $this->makeZone('Zone 1');
        $nombreUsersAvant = User::query()->count();

        Sanctum::actingAs($gestionnaire);

        $response = $this->postJson('/api/users', [
            'name' => 'Collecteur Test',
            'email' => 'collecteur_test@test.com',
            'password' => 'password',
            'role' => 'collecteur',
            'zone_ids' => [$zone->id, 99999],
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['zone_ids.1']);
        $this->assertDatabaseCount('users', $nombreUsersAvant);
        $this->assertDatabaseCount('zone_collecteur', 0);
    }

    public function test_creation_refuse_le_role_citoyen(): void
    {
        $gestionnaire = $this->makeUser(RoleUtilisateur::Gestionnaire);

        Sanctum::actingAs($gestionnaire);

        $response = $this->postJson('/api/users', [
            'name' => 'Citoyen Test',
            'email' => 'citoyen_test@test.com',
            'password' => 'password',
            'role' => 'citoyen',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['role']);
    }

    public function test_creation_refuse_email_en_double(): void
    {
        $gestionnaire = $this->makeUser(RoleUtilisateur::Gestionnaire);
        $this->makeUser(RoleUtilisateur::Citoyen); // email unique

        Sanctum::actingAs($gestionnaire);

        $response = $this->postJson('/api/users', [
            'name' => 'Test',
            'email' => User::query()->first()->email,
            'password' => 'password',
            'role' => 'collecteur',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['email']);
    }

    public function test_creation_refuse_zone_ids_pour_un_gestionnaire(): void
    {
        $gestionnaire = $this->makeUser(RoleUtilisateur::Gestionnaire);
        $zone = $this->makeZone('Zone 1');

        Sanctum::actingAs($gestionnaire);

        $response = $this->postJson('/api/users', [
            'name' => 'Gestionnaire Test',
            'email' => 'gest_test@test.com',
            'password' => 'password',
            'role' => 'gestionnaire',
            'zone_ids' => [$zone->id],
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['zone_ids']);
    }

    public function test_creation_refuse_password_trop_court(): void
    {
        $gestionnaire = $this->makeUser(RoleUtilisateur::Gestionnaire);

        Sanctum::actingAs($gestionnaire);

        $response = $this->postJson('/api/users', [
            'name' => 'Test',
            'email' => 'test@test.com',
            'password' => 'abc',
            'role' => 'collecteur',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['password']);
    }

    public function test_citoyen_ne_peut_pas_creer_de_compte(): void
    {
        $citoyen = $this->makeUser(RoleUtilisateur::Citoyen);

        Sanctum::actingAs($citoyen);

        $this->postJson('/api/users', [
            'name' => 'Test',
            'email' => 'test@test.com',
            'password' => 'password',
            'role' => 'collecteur',
        ])->assertStatus(403);
    }

    public function test_collecteur_ne_peut_pas_creer_de_compte(): void
    {
        $collecteur = $this->makeUser(RoleUtilisateur::Collecteur);

        Sanctum::actingAs($collecteur);

        $this->postJson('/api/users', [
            'name' => 'Test',
            'email' => 'test@test.com',
            'password' => 'password',
            'role' => 'collecteur',
        ])->assertStatus(403);
    }

    // ─── PATCH /api/users/{id} ──────────────────────────────────────────

    public function test_gestionnaire_modifie_le_nom(): void
    {
        $gestionnaire = $this->makeUser(RoleUtilisateur::Gestionnaire);
        $cible = $this->makeUser(RoleUtilisateur::Collecteur);

        Sanctum::actingAs($gestionnaire);

        $response = $this->patchJson("/api/users/{$cible->id}", [
            'name' => 'Nouveau Nom',
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('data.name', 'Nouveau Nom');
        $this->assertDatabaseHas('users', ['id' => $cible->id, 'name' => 'Nouveau Nom']);
    }

    public function test_patch_refuse_le_champ_role(): void
    {
        $gestionnaire = $this->makeUser(RoleUtilisateur::Gestionnaire);
        $cible = $this->makeUser(RoleUtilisateur::Collecteur);

        Sanctum::actingAs($gestionnaire);

        $response = $this->patchJson("/api/users/{$cible->id}", [
            'role' => 'gestionnaire',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['role']);
        $this->assertDatabaseHas('users', ['id' => $cible->id, 'role' => 'collecteur']);
    }

    public function test_patch_refuse_zone_ids_sur_non_collecteur(): void
    {
        $gestionnaire = $this->makeUser(RoleUtilisateur::Gestionnaire);
        $zone = $this->makeZone('Zone 1');
        $cible = $this->makeUser(RoleUtilisateur::Gestionnaire);

        Sanctum::actingAs($gestionnaire);

        $response = $this->patchJson("/api/users/{$cible->id}", [
            'zone_ids' => [$zone->id],
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['zone_ids']);
    }

    public function test_patch_zone_ids_remplace_la_liste(): void
    {
        $gestionnaire = $this->makeUser(RoleUtilisateur::Gestionnaire);
        $zone1 = $this->makeZone('Zone 1');
        $zone2 = $this->makeZone('Zone 2');
        $zone3 = $this->makeZone('Zone 3');
        $collecteur = $this->makeUser(RoleUtilisateur::Collecteur);
        $collecteur->zones()->attach([$zone1->id, $zone2->id]);

        Sanctum::actingAs($gestionnaire);

        $response = $this->patchJson("/api/users/{$collecteur->id}", [
            'zone_ids' => [$zone2->id, $zone3->id],
        ]);

        $response->assertStatus(200);
        $collecteur->refresh();
        $this->assertEqualsCanonicalizing(
            [$zone2->id, $zone3->id],
            $collecteur->zones()->pluck('zones.id')->all()
        );
    }

     public function test_patch_refuse_desactivation_du_dernier_gestionnaire_actif(): void
    {
        $gestionnaire = $this->makeUser(RoleUtilisateur::Gestionnaire);
        $gestionnaire->forceFill(['actif' => false])->save(); // inactif, mais authentifié

        $autreGestionnaire = $this->makeUser(RoleUtilisateur::Gestionnaire); // le seul actif

        Sanctum::actingAs($gestionnaire);

        $response = $this->patchJson("/api/users/{$autreGestionnaire->id}", [
            'actif' => false,
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['actif']);
    }

    public function test_patch_refuse_auto_desactivation(): void
    {
        $gestionnaire = $this->makeUser(RoleUtilisateur::Gestionnaire);
        $this->makeUser(RoleUtilisateur::Gestionnaire); // un autre gestionnaire pour que le dernier garde-fou ne s'applique pas

        Sanctum::actingAs($gestionnaire);

        $response = $this->patchJson("/api/users/{$gestionnaire->id}", [
            'actif' => false,
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['actif']);
    }

    public function test_patch_utilisateur_inexistant_renvoie_404(): void
    {
        $gestionnaire = $this->makeUser(RoleUtilisateur::Gestionnaire);

        Sanctum::actingAs($gestionnaire);

        $this->patchJson('/api/users/99999', ['name' => 'X'])->assertStatus(404);
    }

    // ─── DELETE /api/users/{id} ─────────────────────────────────────────

    public function test_delete_desactive_logiquement_un_collecteur_avec_signalements(): void
    {
        $gestionnaire = $this->makeUser(RoleUtilisateur::Gestionnaire);
        $citoyen = $this->makeUser(RoleUtilisateur::Citoyen);
        $collecteur = $this->makeUser(RoleUtilisateur::Collecteur);
        $zone = $this->makeZone('Zone 1');

        $signalement = new Signalement();
        $signalement->zone_id = $zone->id;
        $signalement->citoyen_id = $citoyen->id;
        $signalement->description = 'Signalement de test';
        $signalement->statut = StatutSignalement::EnAttente;
        $signalement->save();

        Sanctum::actingAs($gestionnaire);

        $response = $this->deleteJson("/api/users/{$collecteur->id}");

        $response->assertStatus(204);
        $this->assertSoftDeleted('users', ['id' => $collecteur->id]);
        $this->assertDatabaseHas('users', ['id' => $collecteur->id, 'actif' => false]);
        // RM-13 : les signalements restent intacts
        $this->assertDatabaseHas('signalements', ['id' => $signalement->id]);
    }

    public function test_delete_refuse_auto_desactivation(): void
    {
        $gestionnaire = $this->makeUser(RoleUtilisateur::Gestionnaire);
        $this->makeUser(RoleUtilisateur::Gestionnaire);

        Sanctum::actingAs($gestionnaire);

        $response = $this->deleteJson("/api/users/{$gestionnaire->id}");

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['user']);
    }

    public function test_delete_refuse_desactivation_du_dernier_gestionnaire_actif(): void
    {
        $gestionnaire = $this->makeUser(RoleUtilisateur::Gestionnaire);
        $gestionnaire->forceFill(['actif' => false])->save(); // inactif, mais authentifié

        $autreGestionnaire = $this->makeUser(RoleUtilisateur::Gestionnaire); // le seul actif

        Sanctum::actingAs($gestionnaire);

        $response = $this->deleteJson("/api/users/{$autreGestionnaire->id}");

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['user']);
    }

    public function test_citoyen_ne_peut_pas_supprimer_de_compte(): void
    {
        $citoyen = $this->makeUser(RoleUtilisateur::Citoyen);
        $cible = $this->makeUser(RoleUtilisateur::Collecteur);

        Sanctum::actingAs($citoyen);

        $this->deleteJson("/api/users/{$cible->id}")->assertStatus(403);
    }

    public function test_collecteur_ne_peut_pas_supprimer_de_compte(): void
    {
        $collecteur = $this->makeUser(RoleUtilisateur::Collecteur);
        $cible = $this->makeUser(RoleUtilisateur::Collecteur);

        Sanctum::actingAs($collecteur);

        $this->deleteJson("/api/users/{$cible->id}")->assertStatus(403);
    }

    public function test_delete_utilisateur_inexistant_renvoie_404(): void
    {
        $gestionnaire = $this->makeUser(RoleUtilisateur::Gestionnaire);

        Sanctum::actingAs($gestionnaire);

        $this->deleteJson('/api/users/99999')->assertStatus(404);
    }
}
