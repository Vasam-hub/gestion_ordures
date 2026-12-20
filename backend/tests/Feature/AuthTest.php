<?php

namespace Tests\Feature;

use App\Enums\RoleUtilisateur;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Authentification de l'API (06_CONTRAT_API.md, US-01, RM-08, RM-22, RM-23).
 * Les comptes de démo viennent des seeders.
 */
class AuthTest extends TestCase
{
    use RefreshDatabase;

    /** Charge les seeders (comptes de démo) après les migrations. */
    protected bool $seed = true;

    /**
     * @param  array<string, mixed>  $surcharge
     * @return array<string, mixed>
     */
    private function inscription(array $surcharge = []): array
    {
        return array_merge([
            'name' => 'Nouveau Citoyen',
            'email' => 'nouveau@test.com',
            'password' => 'motdepasse1',
            'password_confirmation' => 'motdepasse1',
        ], $surcharge);
    }

    public function test_inscription_cree_un_citoyen_et_ignore_le_role_du_body(): void
    {
        // RM-22 : un role présent dans le body est ignoré.
        $reponse = $this->postJson('/api/register', $this->inscription(['role' => 'gestionnaire']));

        $reponse->assertCreated()
            ->assertJsonPath('data.user.email', 'nouveau@test.com')
            ->assertJsonPath('data.user.role', 'citoyen')
            ->assertJsonPath('data.user.actif', true)
            ->assertJsonStructure(['data' => ['user' => ['id', 'name', 'email', 'role', 'organisation_id', 'actif'], 'token']])
            ->assertJsonMissingPath('data.user.password');

        $this->assertNotEmpty($reponse->json('data.token'));
        $this->assertSame(
            RoleUtilisateur::Citoyen,
            User::where('email', 'nouveau@test.com')->firstOrFail()->role
        );
    }

    public function test_inscription_refuse_un_email_deja_utilise(): void
    {
        $this->postJson('/api/register', $this->inscription(['email' => 'citoyen1@test.com']))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email']);

        // RM-08 : la comparaison ignore la casse.
        $this->postJson('/api/register', $this->inscription(['email' => 'CITOYEN1@TEST.COM']))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_connexion_reussie_renvoie_un_jeton(): void
    {
        $this->postJson('/api/login', ['email' => 'admin@test.com', 'password' => 'password'])
            ->assertOk()
            ->assertJsonPath('data.user.role', 'gestionnaire')
            ->assertJsonStructure(['data' => ['user' => ['id', 'name', 'email', 'role'], 'token']])
            ->assertJsonMissingPath('data.user.password');

        $this->assertNotNull(User::where('email', 'admin@test.com')->firstOrFail()->last_login_at);
    }

    public function test_connexion_refuse_un_mauvais_mot_de_passe(): void
    {
        $this->postJson('/api/login', ['email' => 'admin@test.com', 'password' => 'faux'])
            ->assertStatus(401)
            ->assertExactJson(['message' => 'Identifiants invalides.']);
    }

    public function test_connexion_d_un_compte_inactif_donne_le_meme_message_generique(): void
    {
        // RM-23 : un compte inactif ne peut pas se connecter, et la réponse
        // ne révèle ni son existence ni son statut.
        $compte = User::where('email', 'citoyen3@test.com')->firstOrFail();
        $compte->actif = false;
        $compte->save();

        $inactif = $this->postJson('/api/login', ['email' => 'citoyen3@test.com', 'password' => 'password']);
        $inconnu = $this->postJson('/api/login', ['email' => 'inconnu@test.com', 'password' => 'password']);

        $inactif->assertStatus(401);
        $inconnu->assertStatus(401);
        $this->assertSame($inconnu->json(), $inactif->json());
    }

    public function test_me_renvoie_l_utilisateur_authentifie(): void
    {
        Sanctum::actingAs(User::where('email', 'citoyen1@test.com')->firstOrFail());

        $this->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('data.email', 'citoyen1@test.com')
            ->assertJsonPath('data.role', 'citoyen');
    }

    public function test_me_sans_jeton_renvoie_401(): void
    {
        $this->getJson('/api/me')
            ->assertStatus(401)
            ->assertExactJson(['message' => 'Non authentifié.']);
    }

    public function test_deconnexion_revoque_le_jeton_courant(): void
    {
        $utilisateur = User::where('email', 'citoyen1@test.com')->firstOrFail();

        // Vrai jeton obtenu par un login : Sanctum::actingAs crée un faux
        // jeton qui ne peut pas être supprimé.
        $jeton = $this->postJson('/api/login', ['email' => 'citoyen1@test.com', 'password' => 'password'])
            ->json('data.token');
        $this->assertSame(1, $utilisateur->tokens()->count());

        $this->withToken($jeton)->postJson('/api/logout')->assertNoContent();

        $this->assertSame(0, $utilisateur->tokens()->count());
    }
}
