<?php

namespace Tests\Feature;

use App\Enums\RoleUtilisateur;
use App\Models\Poubelle;
use App\Models\Signalement;
use App\Models\User;
use App\Models\Zone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Signalements de l'API (06_CONTRAT_API.md, RM-01, RM-02, RM-13, RM-15, RM-16, RM-17).
 * Les comptes, zones et signalements de démo viennent des seeders.
 */
class SignalementTest extends TestCase
{
    use RefreshDatabase;

    /** Charge les seeders (comptes, zones et signalements de démo). */
    protected bool $seed = true;

    private function connecte(string $email): User
    {
        $utilisateur = User::where('email', $email)->firstOrFail();
        Sanctum::actingAs($utilisateur);

        return $utilisateur;
    }

    /** Crée un compte hors seeders (role assigné explicitement : hors $fillable). */
    private function nouveauCompte(RoleUtilisateur $role, string $email): User
    {
        $utilisateur = new User(['name' => 'Compte Test', 'email' => $email, 'password' => 'password']);
        $utilisateur->role = $role;
        $utilisateur->actif = true;
        $utilisateur->save();

        return $utilisateur;
    }

    private function nouvellePoubelle(User $proprietaire, float $latitude, float $longitude): Poubelle
    {
        $poubelle = new Poubelle(['libelle' => 'Maison', 'latitude' => $latitude, 'longitude' => $longitude]);
        $poubelle->user_id = $proprietaire->id;
        $poubelle->save();

        return $poubelle;
    }

    private function zoneA(): Zone
    {
        return Zone::where('nom', 'Zone A')->firstOrFail();
    }

    /**
     * Identifiants de la liste, triés pour comparer sans dépendre de l'ordre.
     *
     * @return list<int>
     */
    private function ids($reponse): array
    {
        return collect($reponse->json('data'))->pluck('id')->sort()->values()->all();
    }

    // ---------------------------------------------------------------- création

    public function test_un_citoyen_cree_un_signalement(): void
    {
        $citoyen = $this->connecte('citoyen1@test.com');
        $zone = $this->zoneA();

        $reponse = $this->postJson('/api/signalements', [
            'zone_id' => $zone->id,
            'description' => 'Poubelle pleine',
            'latitude' => 6.45,
            'longitude' => 2.35,
        ]);

        $reponse->assertCreated()
            ->assertJsonPath('data.zone.id', $zone->id)
            ->assertJsonPath('data.zone.nom', 'Zone A')
            ->assertJsonPath('data.citoyen.id', $citoyen->id)
            ->assertJsonPath('data.statut', 'en_attente')
            ->assertJsonPath('data.latitude', 6.45)
            ->assertJsonPath('data.longitude', 2.35)
            ->assertJsonPath('data.collecte_par', null)
            ->assertJsonPath('data.collecte_at', null);

        $this->assertDatabaseHas('signalements', [
            'id' => $reponse->json('data.id'),
            'citoyen_id' => $citoyen->id,
            'statut' => 'en_attente',
        ]);
    }

    public function test_les_champs_reserves_au_serveur_sont_ignores(): void
    {
        $citoyen = $this->connecte('citoyen1@test.com');
        $autre = User::where('email', 'citoyen2@test.com')->firstOrFail();
        $gestionnaire = User::where('email', 'admin@test.com')->firstOrFail();

        // RM-02, RM-03, RM-11 : citoyen_id, statut et collecte_* viennent du serveur.
        $this->postJson('/api/signalements', [
            'zone_id' => $this->zoneA()->id,
            'statut' => 'collecte',
            'citoyen_id' => $autre->id,
            'collecte_par' => $gestionnaire->id,
            'collecte_at' => now()->toIso8601String(),
        ])
            ->assertCreated()
            ->assertJsonPath('data.statut', 'en_attente')
            ->assertJsonPath('data.citoyen.id', $citoyen->id)
            ->assertJsonPath('data.collecte_par', null)
            ->assertJsonPath('data.collecte_at', null);
    }

    public function test_un_collecteur_ne_peut_pas_creer_un_signalement(): void
    {
        $this->connecte('collecteur1@test.com');
        $avant = Signalement::count();

        $this->postJson('/api/signalements', ['zone_id' => $this->zoneA()->id])
            ->assertForbidden()
            ->assertExactJson(['message' => "Vous n'avez pas le droit d'effectuer cette action."]);

        $this->assertSame($avant, Signalement::count());
    }

    public function test_un_gestionnaire_ne_peut_pas_creer_un_signalement(): void
    {
        // RM-02 : signalement.create est exclusif au rôle citoyen.
        $this->connecte('admin@test.com');
        $avant = Signalement::count();

        $this->postJson('/api/signalements', ['zone_id' => $this->zoneA()->id])->assertForbidden();

        $this->assertSame($avant, Signalement::count());
    }

    public function test_la_creation_sans_jeton_renvoie_401(): void
    {
        $this->postJson('/api/signalements', ['zone_id' => $this->zoneA()->id])
            ->assertStatus(401)
            ->assertExactJson(['message' => 'Non authentifié.']);
    }

    // -------------------------------------------------------------- validation

    public function test_la_zone_est_obligatoire_existante_et_active(): void
    {
        $this->connecte('citoyen1@test.com');
        $inactive = Zone::create(['nom' => 'Zone Inactive', 'actif' => false]);
        $supprimee = Zone::create(['nom' => 'Zone Supprimee']);
        $supprimee->delete();
        $avant = Signalement::count();

        // RM-01 : sans zone, zone inexistante, inactive ou supprimée.
        foreach ([[], ['zone_id' => 99999], ['zone_id' => $inactive->id], ['zone_id' => $supprimee->id]] as $corps) {
            $this->postJson('/api/signalements', $corps)
                ->assertStatus(422)
                ->assertJsonValidationErrors(['zone_id']);
        }

        $this->assertSame($avant, Signalement::count());
    }

    public function test_les_coordonnees_hors_bornes_ou_isolees_sont_refusees(): void
    {
        $this->connecte('citoyen1@test.com');
        $zone = $this->zoneA()->id;

        // RM-17 : les deux ou aucune, dans les bornes.
        $cas = [
            [['latitude' => 6.45], 'longitude'],
            [['longitude' => 2.35], 'latitude'],
            [['latitude' => 200, 'longitude' => 2.35], 'latitude'],
            [['latitude' => -91, 'longitude' => 0], 'latitude'],
            [['latitude' => 6.45, 'longitude' => 181], 'longitude'],
            [['latitude' => 6.45, 'longitude' => -181], 'longitude'],
        ];

        foreach ($cas as [$coordonnees, $champEnErreur]) {
            $this->postJson('/api/signalements', ['zone_id' => $zone] + $coordonnees)
                ->assertStatus(422)
                ->assertJsonValidationErrors([$champEnErreur]);
        }
    }

    public function test_un_signalement_sans_coordonnees_ou_aux_bornes_est_accepte(): void
    {
        $this->connecte('citoyen1@test.com');
        $zone = $this->zoneA()->id;

        $this->postJson('/api/signalements', ['zone_id' => $zone])
            ->assertCreated()
            ->assertJsonPath('data.latitude', null)
            ->assertJsonPath('data.longitude', null);

        $this->postJson('/api/signalements', ['zone_id' => $zone, 'latitude' => 90, 'longitude' => -180])
            ->assertCreated();
    }

    public function test_la_description_trop_longue_est_refusee(): void
    {
        $this->connecte('citoyen1@test.com');

        $this->postJson('/api/signalements', [
            'zone_id' => $this->zoneA()->id,
            'description' => str_repeat('a', 1001),
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['description']);
    }

    // ----------------------------------------------------------------- poubelle

    public function test_les_coordonnees_de_la_poubelle_sont_copiees(): void
    {
        // RM-16
        $citoyen = $this->connecte('citoyen1@test.com');
        $poubelle = $this->nouvellePoubelle($citoyen, 6.3703, 2.3912);

        $this->postJson('/api/signalements', ['zone_id' => $this->zoneA()->id, 'poubelle_id' => $poubelle->id])
            ->assertCreated()
            ->assertJsonPath('data.poubelle_id', $poubelle->id)
            ->assertJsonPath('data.latitude', 6.3703)
            ->assertJsonPath('data.longitude', 2.3912);
    }

    public function test_les_coordonnees_explicites_l_emportent_sur_celles_de_la_poubelle(): void
    {
        $citoyen = $this->connecte('citoyen1@test.com');
        $poubelle = $this->nouvellePoubelle($citoyen, 6.3703, 2.3912);

        $this->postJson('/api/signalements', [
            'zone_id' => $this->zoneA()->id,
            'poubelle_id' => $poubelle->id,
            'latitude' => 6.5,
            'longitude' => 2.5,
        ])
            ->assertCreated()
            ->assertJsonPath('data.latitude', 6.5)
            ->assertJsonPath('data.longitude', 2.5);
    }

    public function test_la_poubelle_d_un_autre_citoyen_est_refusee(): void
    {
        // RM-15 : même réponse pour une poubelle d'autrui, inexistante ou supprimée,
        // pour ne pas révéler son existence.
        $citoyen = $this->connecte('citoyen1@test.com');
        $autre = User::where('email', 'citoyen2@test.com')->firstOrFail();
        $poubelleAutrui = $this->nouvellePoubelle($autre, 6.4, 2.4);
        $poubelleSupprimee = $this->nouvellePoubelle($citoyen, 6.4, 2.4);
        $poubelleSupprimee->delete();
        $zone = $this->zoneA()->id;

        $reponses = [];
        foreach ([$poubelleAutrui->id, 99999, $poubelleSupprimee->id] as $identifiant) {
            $reponses[] = $this->postJson('/api/signalements', ['zone_id' => $zone, 'poubelle_id' => $identifiant])
                ->assertStatus(422)
                ->assertJsonValidationErrors(['poubelle_id'])
                ->json();
        }

        $this->assertSame($reponses[0], $reponses[1]);
        $this->assertSame($reponses[0], $reponses[2]);
    }

    // ------------------------------------------------------------------- liste

    public function test_un_citoyen_ne_voit_que_ses_signalements(): void
    {
        $citoyen = $this->connecte('citoyen1@test.com');
        $attendus = Signalement::where('citoyen_id', $citoyen->id)->pluck('id')->sort()->values()->all();
        $this->assertNotEmpty($attendus);

        $reponse = $this->getJson('/api/signalements')->assertOk();

        $this->assertSame($attendus, $this->ids($reponse));
        $this->assertSame([$citoyen->id], collect($reponse->json('data'))->pluck('citoyen.id')->unique()->values()->all());
    }

    public function test_un_collecteur_ne_voit_que_les_signalements_de_ses_zones(): void
    {
        $collecteur = $this->connecte('collecteur1@test.com');
        $zones = $collecteur->zones()->pluck('zones.id');
        $attendus = Signalement::whereIn('zone_id', $zones)->pluck('id')->sort()->values()->all();
        $this->assertNotEmpty($attendus);
        // Il existe des signalements hors de ses zones : ils ne doivent pas apparaître.
        $this->assertGreaterThan(count($attendus), Signalement::count());

        $reponse = $this->getJson('/api/signalements')->assertOk();

        $this->assertSame($attendus, $this->ids($reponse));
        foreach (collect($reponse->json('data'))->pluck('zone.id')->unique() as $zoneId) {
            $this->assertTrue($zones->contains($zoneId));
        }
    }

    public function test_un_collecteur_sans_zone_recoit_une_liste_vide(): void
    {
        // RM-06 : un collecteur sans zone affectée ne voit rien.
        Sanctum::actingAs($this->nouveauCompte(RoleUtilisateur::Collecteur, 'sans.zone@test.com'));

        $this->getJson('/api/signalements')
            ->assertOk()
            ->assertJsonPath('data', [])
            ->assertJsonPath('meta.total', 0);
    }

    public function test_un_gestionnaire_voit_tous_les_signalements(): void
    {
        $this->connecte('admin@test.com');

        $this->getJson('/api/signalements?per_page=100')
            ->assertOk()
            ->assertJsonPath('meta.total', Signalement::count())
            ->assertJsonCount(Signalement::count(), 'data');
    }

    public function test_les_filtres_statut_et_zone_se_cumulent(): void
    {
        $this->connecte('admin@test.com');

        $seul = $this->getJson('/api/signalements?statut=en_cours&per_page=100')->assertOk();
        $this->assertNotEmpty($seul->json('data'));
        $this->assertSame(['en_cours'], collect($seul->json('data'))->pluck('statut')->unique()->values()->all());
        $this->assertSame(Signalement::where('statut', 'en_cours')->count(), $seul->json('meta.total'));

        // Cumul par ET logique : statut ET zone.
        $zoneId = Signalement::where('statut', 'en_cours')->firstOrFail()->zone_id;
        $cumul = $this->getJson('/api/signalements?statut=en_cours&zone_id='.$zoneId.'&per_page=100')->assertOk();
        $this->assertSame(
            Signalement::where('statut', 'en_cours')->where('zone_id', $zoneId)->count(),
            $cumul->json('meta.total')
        );
        $this->assertSame([$zoneId], collect($cumul->json('data'))->pluck('zone.id')->unique()->values()->all());
    }

    public function test_le_tri_et_la_pagination(): void
    {
        $this->connecte('admin@test.com');

        // D8 : created_at_asc pour l'itinéraire, created_at_desc par défaut.
        $croissant = $this->getJson('/api/signalements?sort=created_at_asc&per_page=100')->json('data.*.created_at');
        $attendu = $croissant;
        sort($attendu);
        $this->assertSame($attendu, $croissant);

        $defaut = $this->getJson('/api/signalements?per_page=100')->json('data.*.created_at');
        $attendu = $defaut;
        rsort($attendu);
        $this->assertSame($attendu, $defaut);

        $total = Signalement::count();
        $this->getJson('/api/signalements?per_page=3')
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('meta.per_page', 3)
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonPath('meta.total', $total)
            ->assertJsonPath('meta.last_page', (int) ceil($total / 3));
    }

    public function test_les_filtres_invalides_sont_refuses(): void
    {
        $this->connecte('admin@test.com');

        $cas = [
            'statut=foo' => 'statut',
            'per_page=500' => 'per_page',
            'per_page=0' => 'per_page',
            'sort=foo' => 'sort',
            'zone_id=abc' => 'zone_id',
            'page=0' => 'page',
        ];

        foreach ($cas as $requete => $champ) {
            $this->getJson('/api/signalements?'.$requete)
                ->assertStatus(422)
                ->assertJsonValidationErrors([$champ]);
        }
    }

    // -------------------------------------------------------------------- show

    public function test_la_lecture_d_un_signalement_dans_son_perimetre(): void
    {
        $citoyen = $this->connecte('citoyen1@test.com');
        $sien = Signalement::where('citoyen_id', $citoyen->id)->firstOrFail();
        $this->getJson('/api/signalements/'.$sien->id)
            ->assertOk()
            ->assertJsonPath('data.id', $sien->id)
            ->assertJsonPath('data.citoyen.id', $citoyen->id);

        $collecteur = $this->connecte('collecteur1@test.com');
        $dansSaZone = Signalement::whereIn('zone_id', $collecteur->zones()->pluck('zones.id'))->firstOrFail();
        $this->getJson('/api/signalements/'.$dansSaZone->id)->assertOk();

        $this->connecte('admin@test.com');
        $this->getJson('/api/signalements/'.$sien->id)->assertOk();
    }

    public function test_la_lecture_hors_perimetre_renvoie_403(): void
    {
        // Non-divulgation : 403 et non 404 quand le signalement existe.
        $citoyen = $this->connecte('citoyen1@test.com');
        $dUnAutre = Signalement::where('citoyen_id', '!=', $citoyen->id)->firstOrFail();
        $this->getJson('/api/signalements/'.$dUnAutre->id)
            ->assertForbidden()
            ->assertExactJson(['message' => "Vous n'avez pas le droit d'effectuer cette action."]);

        $collecteur = $this->connecte('collecteur2@test.com');
        $horsZone = Signalement::whereNotIn('zone_id', $collecteur->zones()->pluck('zones.id'))->firstOrFail();
        $this->getJson('/api/signalements/'.$horsZone->id)->assertForbidden();
    }

    public function test_un_signalement_inexistant_renvoie_404(): void
    {
        $this->connecte('admin@test.com');

        $this->getJson('/api/signalements/999999')
            ->assertNotFound()
            ->assertExactJson(['message' => 'Ressource introuvable.']);
    }

    public function test_aucun_email_n_est_expose(): void
    {
        // 06_CONTRAT_API.md : citoyen.email n'est jamais retourné.
        $this->connecte('admin@test.com');
        $signalement = Signalement::firstOrFail();

        $this->assertStringNotContainsString('"email"', $this->getJson('/api/signalements')->getContent());
        $this->assertStringNotContainsString('"email"', $this->getJson('/api/signalements/'.$signalement->id)->getContent());
    }

    public function test_les_signalements_d_un_citoyen_desactive_restent_visibles(): void
    {
        // RM-13 : désactiver un compte ne touche pas à ses signalements.
        $citoyen = User::where('email', 'citoyen1@test.com')->firstOrFail();
        $signalement = Signalement::where('citoyen_id', $citoyen->id)->firstOrFail();
        $citoyen->actif = false;
        $citoyen->save();
        $citoyen->delete();

        $this->connecte('admin@test.com');

        $this->getJson('/api/signalements/'.$signalement->id)
            ->assertOk()
            ->assertJsonPath('data.citoyen.id', $citoyen->id)
            ->assertJsonPath('data.citoyen.name', $citoyen->name);
    }
}
