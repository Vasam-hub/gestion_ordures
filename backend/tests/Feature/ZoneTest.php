<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Zone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Zones de l'API (06_CONTRAT_API.md, D6, RM-07, RM-12).
 * Les comptes et les zones de démo viennent des seeders.
 */
class ZoneTest extends TestCase
{
    use RefreshDatabase;

    /** Charge les seeders (comptes et zones de démo) après les migrations. */
    protected bool $seed = true;

    /** Connecte le compte de démo demandé. */
    private function connecte(string $email): User
    {
        $utilisateur = User::where('email', $email)->firstOrFail();
        Sanctum::actingAs($utilisateur);

        return $utilisateur;
    }

    public function test_un_citoyen_peut_lister_les_zones_triees_par_nom(): void
    {
        $this->connecte('citoyen1@test.com');

        $reponse = $this->getJson('/api/zones')->assertOk();

        $noms = collect($reponse->json('data'))->pluck('nom')->all();
        $tries = $noms;
        sort($tries);

        $this->assertCount(3, $noms);
        $this->assertSame($tries, $noms);
    }

    public function test_la_liste_exclut_les_zones_inactives_et_supprimees(): void
    {
        Zone::create(['nom' => 'Zone Inactive', 'actif' => false]);
        Zone::create(['nom' => 'Zone Supprimee'])->delete();
        $this->connecte('citoyen1@test.com');

        $noms = collect($this->getJson('/api/zones')->assertOk()->json('data'))->pluck('nom')->all();

        $this->assertNotContains('Zone Inactive', $noms);
        $this->assertNotContains('Zone Supprimee', $noms);
    }

    public function test_un_citoyen_ne_peut_pas_creer_une_zone(): void
    {
        $this->connecte('citoyen1@test.com');

        $this->postJson('/api/zones', ['nom' => 'Zone Test'])
            ->assertForbidden()
            ->assertExactJson(['message' => "Vous n'avez pas le droit d'effectuer cette action."]);

        $this->assertDatabaseMissing('zones', ['nom' => 'Zone Test']);
    }

    public function test_un_collecteur_ne_peut_pas_creer_une_zone(): void
    {
        $this->connecte('collecteur1@test.com');

        $this->postJson('/api/zones', ['nom' => 'Zone Test'])->assertForbidden();

        $this->assertDatabaseMissing('zones', ['nom' => 'Zone Test']);
    }

    public function test_un_gestionnaire_peut_creer_une_zone(): void
    {
        $this->connecte('admin@test.com');

        $this->postJson('/api/zones', ['nom' => 'Zone Test', 'description' => 'zone de test'])
            ->assertCreated()
            ->assertJsonPath('data.nom', 'Zone Test')
            ->assertJsonPath('data.actif', true);

        $this->assertDatabaseHas('zones', ['nom' => 'Zone Test']);
    }

    public function test_le_nom_d_une_zone_est_unique_sans_tenir_compte_de_la_casse(): void
    {
        $this->connecte('admin@test.com');

        // RM-07 : même nom, casse différente, espaces autour.
        foreach (['Zone A', 'ZONE A', '  zone a  '] as $nom) {
            $this->postJson('/api/zones', ['nom' => $nom])
                ->assertStatus(422)
                ->assertJsonValidationErrors(['nom']);
        }
    }

    public function test_une_zone_peut_garder_son_nom_mais_pas_prendre_celui_d_une_autre(): void
    {
        $this->connecte('admin@test.com');
        $zone = Zone::where('nom', 'Zone A')->firstOrFail();

        $this->patchJson('/api/zones/'.$zone->id, ['nom' => 'Zone A'])->assertOk();
        $this->patchJson('/api/zones/'.$zone->id, ['nom' => 'Zone B'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['nom']);
    }

    public function test_une_zone_referencee_par_des_signalements_ne_peut_pas_etre_supprimee(): void
    {
        $this->connecte('admin@test.com');
        $zone = Zone::where('nom', 'Zone A')->firstOrFail();
        $this->assertTrue($zone->signalements()->exists());

        // RM-12
        $this->deleteJson('/api/zones/'.$zone->id)
            ->assertStatus(422)
            ->assertJsonValidationErrors(['zone']);

        $this->assertNotSoftDeleted('zones', ['id' => $zone->id]);
    }

    public function test_une_zone_avec_un_collecteur_affecte_ne_peut_pas_etre_supprimee(): void
    {
        $this->connecte('admin@test.com');
        $zone = Zone::create(['nom' => 'Zone Avec Collecteur']);
        $zone->collecteurs()->attach(User::where('email', 'collecteur1@test.com')->firstOrFail()->id);
        $this->assertFalse($zone->signalements()->exists());

        // RM-12 : un collecteur affecté suffit à bloquer la suppression.
        $this->deleteJson('/api/zones/'.$zone->id)
            ->assertStatus(422)
            ->assertJsonValidationErrors(['zone']);

        $this->assertNotSoftDeleted('zones', ['id' => $zone->id]);
    }

    public function test_une_zone_vide_est_supprimee_logiquement(): void
    {
        $this->connecte('admin@test.com');
        $zone = Zone::create(['nom' => 'Zone Vide']);

        $this->deleteJson('/api/zones/'.$zone->id)->assertNoContent();

        // Suppression logique : deleted_at renseigné et actif à false.
        $this->assertSoftDeleted('zones', ['id' => $zone->id]);
        $this->assertDatabaseHas('zones', ['id' => $zone->id, 'actif' => false]);
    }

    public function test_un_citoyen_ne_peut_pas_supprimer_une_zone(): void
    {
        $this->connecte('citoyen1@test.com');
        $zone = Zone::create(['nom' => 'Zone Vide']);

        $this->deleteJson('/api/zones/'.$zone->id)->assertForbidden();

        $this->assertNotSoftDeleted('zones', ['id' => $zone->id]);
    }
}
