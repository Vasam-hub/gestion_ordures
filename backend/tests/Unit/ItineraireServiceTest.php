<?php

use App\Enums\RoleUtilisateur;
use App\Enums\StatutSignalement;
use App\Models\Signalement;
use App\Models\User;
use App\Models\Zone;
use App\Services\ItineraireService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

function createItineraireSignalement(
    Zone $zone,
    User $citoyen,
    string $description,
    ?float $latitude,
    ?float $longitude,
    StatutSignalement $statut,
    $createdAt,
): Signalement {
    $signalement = new Signalement;
    $signalement->zone_id = $zone->getKey();
    $signalement->citoyen_id = $citoyen->getKey();
    $signalement->description = $description;
    $signalement->latitude = $latitude;
    $signalement->longitude = $longitude;
    $signalement->statut = $statut;
    $signalement->created_at = $createdAt;
    $signalement->updated_at = $createdAt;
    $signalement->save();

    return $signalement;
}

function createItineraireZone(): Zone
{
    return Zone::create([
        'nom' => 'Zone itinéraire',
        'description' => null,
        'actif' => true,
    ]);
}

function createItineraireCitoyen(): User
{
    return User::factory()->create([
        'role' => RoleUtilisateur::Citoyen,
        'actif' => true,
    ]);
}

test('it suggests the nearest neighbor order from the oldest signalement', function () {
    $zone = createItineraireZone();
    $citoyen = createItineraireCitoyen();
    $premier = createItineraireSignalement(
        $zone,
        $citoyen,
        'Premier',
        48.8566,
        2.3522,
        StatutSignalement::EnAttente,
        now()->subMinutes(30),
    );
    $second = createItineraireSignalement(
        $zone,
        $citoyen,
        'Second',
        48.8570,
        2.3530,
        StatutSignalement::EnCours,
        now()->subMinutes(20),
    );
    $troisieme = createItineraireSignalement(
        $zone,
        $citoyen,
        'Troisième',
        48.8580,
        2.3510,
        StatutSignalement::EnAttente,
        now()->subMinutes(10),
    );

    $resultat = (new ItineraireService)->suggerer($zone);

    expect($resultat['ordre_visite'])
        ->toHaveCount(3)
        ->and(array_column($resultat['ordre_visite'], 'signalement_id'))
        ->toBe([$premier->getKey(), $second->getKey(), $troisieme->getKey()])
        ->and($resultat['ordre_visite'][0]['distance_depuis_precedent_km'])
        ->toBe(0.0)
        ->and($resultat['distance_totale_km'])
        ->toBeGreaterThan(0.1)
        ->toBeLessThan(0.5)
        ->and($resultat['temps_estime_total_min'])
        ->toBe($resultat['distance_totale_km'] / 15 * 60);
});

test('it returns zero totals for one localisable signalement', function () {
    $zone = createItineraireZone();
    $citoyen = createItineraireCitoyen();
    $signalement = createItineraireSignalement(
        $zone,
        $citoyen,
        'Unique',
        48.8566,
        2.3522,
        StatutSignalement::EnAttente,
        now(),
    );

    $resultat = (new ItineraireService)->suggerer($zone);

    expect($resultat['ordre_visite'])
        ->toHaveCount(1)
        ->and($resultat['ordre_visite'][0]['signalement_id'])
        ->toBe($signalement->getKey())
        ->and($resultat['distance_totale_km'])
        ->toBe(0.0)
        ->and($resultat['temps_estime_total_min'])
        ->toBe(0.0);
});

test('it returns empty arrays and zero totals for an empty zone', function () {
    $zone = createItineraireZone();

    $resultat = (new ItineraireService)->suggerer($zone);

    expect($resultat['ordre_visite'])
        ->toBe([])
        ->and($resultat['distance_totale_km'])
        ->toBe(0.0)
        ->and($resultat['temps_estime_total_min'])
        ->toBe(0.0)
        ->and($resultat['signalements_sans_coordonnees'])
        ->toBe([]);
});

test('it sorts signalements without coordinates by age', function () {
    $zone = createItineraireZone();
    $citoyen = createItineraireCitoyen();
    $ancien = createItineraireSignalement(
        $zone,
        $citoyen,
        'Ancien',
        null,
        null,
        StatutSignalement::EnAttente,
        now()->subMinutes(20),
    );
    $recent = createItineraireSignalement(
        $zone,
        $citoyen,
        'Récent',
        null,
        null,
        StatutSignalement::EnCours,
        now()->subMinutes(10),
    );

    $resultat = (new ItineraireService)->suggerer($zone);

    expect($resultat['ordre_visite'])
        ->toBe([])
        ->and(array_column($resultat['signalements_sans_coordonnees'], 'signalement_id'))
        ->toBe([$ancien->getKey(), $recent->getKey()])
        ->and($resultat['signalements_sans_coordonnees'][0]['created_at'])
        ->toBeString();
});

test('it excludes collected signalements from the visit order', function () {
    $zone = createItineraireZone();
    $citoyen = createItineraireCitoyen();
    createItineraireSignalement(
        $zone,
        $citoyen,
        'Collecté',
        48.8566,
        2.3522,
        StatutSignalement::Collecte,
        now()->subMinutes(20),
    );
    $nonCollecte = createItineraireSignalement(
        $zone,
        $citoyen,
        'À visiter',
        48.8570,
        2.3530,
        StatutSignalement::EnAttente,
        now()->subMinutes(10),
    );

    $resultat = (new ItineraireService)->suggerer($zone);

    expect($resultat['ordre_visite'])
        ->toHaveCount(1)
        ->and($resultat['ordre_visite'][0]['signalement_id'])
        ->toBe($nonCollecte->getKey());
});

test('it separates localisable and unlocalisable signalements', function () {
    $zone = createItineraireZone();
    $citoyen = createItineraireCitoyen();
    $localisable = createItineraireSignalement(
        $zone,
        $citoyen,
        'Localisable',
        48.8566,
        2.3522,
        StatutSignalement::EnAttente,
        now()->subMinutes(20),
    );
    $sansCoordonnees = createItineraireSignalement(
        $zone,
        $citoyen,
        'Sans coordonnées',
        null,
        2.3522,
        StatutSignalement::EnCours,
        now()->subMinutes(10),
    );

    $resultat = (new ItineraireService)->suggerer($zone);

    expect($resultat['ordre_visite'][0]['signalement_id'])
        ->toBe($localisable->getKey())
        ->and($resultat['signalements_sans_coordonnees'][0]['signalement_id'])
        ->toBe($sansCoordonnees->getKey());
});
