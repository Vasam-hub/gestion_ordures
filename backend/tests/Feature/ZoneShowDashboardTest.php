<?php

use App\Enums\RoleUtilisateur;
use App\Enums\StatutSignalement;
use App\Models\Signalement;
use App\Models\User;
use App\Models\Zone;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function createZoneShowUser(RoleUtilisateur $role): User
{
    return User::factory()->create([
        'role' => $role,
        'actif' => true,
    ]);
}

function createZoneShowSignalement(
    Zone $zone,
    User $citoyen,
    string $description,
    ?float $latitude,
    ?float $longitude,
    StatutSignalement $statut,
): Signalement {
    $signalement = new Signalement;
    $signalement->zone_id = $zone->getKey();
    $signalement->citoyen_id = $citoyen->getKey();
    $signalement->description = $description;
    $signalement->latitude = $latitude;
    $signalement->longitude = $longitude;
    $signalement->statut = $statut;
    $signalement->save();

    return $signalement;
}

test('a gestionnaire can show a zone itinerary', function () {
    $gestionnaire = createZoneShowUser(RoleUtilisateur::Gestionnaire);
    $zone = Zone::create([
        'nom' => 'Zone détail',
        'description' => 'Description détail',
        'actif' => true,
    ]);

    $this->actingAs($gestionnaire)
        ->get(route('dashboard.zones.show', $zone))
        ->assertOk()
        ->assertViewIs('dashboard.zones.show')
        ->assertSee('Zone détail')
        ->assertSee('Aucun signalement dans cette zone.');
});

test('a citizen cannot show a zone itinerary', function () {
    $citoyen = createZoneShowUser(RoleUtilisateur::Citoyen);
    $zone = Zone::create(['nom' => 'Zone citoyen', 'description' => null, 'actif' => true]);

    $this->actingAs($citoyen)
        ->get(route('dashboard.zones.show', $zone))
        ->assertForbidden();
});

test('a collector cannot show a zone itinerary', function () {
    $collecteur = createZoneShowUser(RoleUtilisateur::Collecteur);
    $zone = Zone::create(['nom' => 'Zone collecteur', 'description' => null, 'actif' => true]);

    $this->actingAs($collecteur)
        ->get(route('dashboard.zones.show', $zone))
        ->assertForbidden();
});

test('a guest is redirected from a zone itinerary', function () {
    $zone = Zone::create(['nom' => 'Zone invitée', 'description' => null, 'actif' => true]);

    $this->get(route('dashboard.zones.show', $zone))
        ->assertRedirect(route('login.show'));
});

test('an unknown zone returns not found', function () {
    $gestionnaire = createZoneShowUser(RoleUtilisateur::Gestionnaire);

    $this->actingAs($gestionnaire)
        ->get('/dashboard/zones/999999')
        ->assertNotFound();
});

test('an empty zone shows an empty state', function () {
    $gestionnaire = createZoneShowUser(RoleUtilisateur::Gestionnaire);
    $zone = Zone::create(['nom' => 'Zone vide', 'description' => null, 'actif' => true]);

    $this->actingAs($gestionnaire)
        ->get(route('dashboard.zones.show', $zone))
        ->assertOk()
        ->assertSee('Aucun signalement dans cette zone.');
});

test('a zone with localisable reports shows the suggested order', function () {
    $gestionnaire = createZoneShowUser(RoleUtilisateur::Gestionnaire);
    $citoyen = createZoneShowUser(RoleUtilisateur::Citoyen);
    $zone = Zone::create(['nom' => 'Zone localisable', 'description' => null, 'actif' => true]);
    createZoneShowSignalement(
        $zone,
        $citoyen,
        'Premier signalement',
        48.8566,
        2.3522,
        StatutSignalement::EnAttente,
    );
    createZoneShowSignalement(
        $zone,
        $citoyen,
        'Second signalement',
        48.8570,
        2.3530,
        StatutSignalement::EnCours,
    );

    $this->actingAs($gestionnaire)
        ->get(route('dashboard.zones.show', $zone))
        ->assertOk()
        ->assertViewHas('itineraire', function (array $itineraire): bool {
            return count($itineraire['ordre_visite']) === 2
                && $itineraire['distance_totale_km'] > 0
                && $itineraire['temps_estime_total_min'] > 0;
        })
        ->assertSee('Premier signalement')
        ->assertSee('Second signalement');
});

test('a zone with unlocalisable reports shows the dedicated block', function () {
    $gestionnaire = createZoneShowUser(RoleUtilisateur::Gestionnaire);
    $citoyen = createZoneShowUser(RoleUtilisateur::Citoyen);
    $zone = Zone::create(['nom' => 'Zone sans coordonnées', 'description' => null, 'actif' => true]);
    createZoneShowSignalement(
        $zone,
        $citoyen,
        'Signalement sans coordonnées',
        null,
        null,
        StatutSignalement::EnAttente,
    );

    $this->actingAs($gestionnaire)
        ->get(route('dashboard.zones.show', $zone))
        ->assertOk()
        ->assertSee('Signalements sans coordonnées')
        ->assertSee('Signalement sans coordonnées')
        ->assertSee('Aucun signalement localisable dans cette zone.');
});
