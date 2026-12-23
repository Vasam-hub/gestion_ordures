<?php

use App\Enums\RoleUtilisateur;
use App\Models\User;
use App\Models\Zone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

function gestionnaireForZoneTest(): User
{
    return User::factory()->create([
        'role' => RoleUtilisateur::Gestionnaire,
        'actif' => true,
    ]);
}

test('a gestionnaire can list zones', function () {
    $gestionnaire = gestionnaireForZoneTest();
    Zone::create(['nom' => 'Zone A - list', 'description' => 'Description A', 'actif' => true]);

    $this->actingAs($gestionnaire)
        ->get(route('dashboard.zones.index'))
        ->assertOk()
        ->assertSee('Zone A - list')
        ->assertSee('Nouvelle zone');
});

test('a citoyen cannot access the zones dashboard', function () {
    $citoyen = User::factory()->create([
        'role' => RoleUtilisateur::Citoyen,
        'actif' => true,
    ]);

    $this->actingAs($citoyen)
        ->get(route('dashboard.zones.index'))
        ->assertForbidden();
});

test('a duplicate zone name is rejected', function () {
    $gestionnaire = gestionnaireForZoneTest();
    Zone::create(['nom' => 'Zone A - duplicate', 'description' => null, 'actif' => true]);

    $this->actingAs($gestionnaire)
        ->post(route('dashboard.zones.store'), [
            'nom' => 'Zone A - duplicate',
            'description' => 'Doublon',
        ])
        ->assertSessionHasErrors([
            'nom' => 'Une zone porte déjà ce nom.',
        ]);

    expect(Zone::query()->where('nom', 'Zone A - duplicate')->count())->toBe(1);
});

test('a referenced zone cannot be deleted', function () {
    $gestionnaire = gestionnaireForZoneTest();
    $citoyen = User::factory()->create([
        'role' => RoleUtilisateur::Citoyen,
        'actif' => true,
    ]);
    $zone = Zone::create(['nom' => 'Zone A - referenced', 'description' => null, 'actif' => true]);

    DB::table('signalements')->insert([
        'zone_id' => $zone->getKey(),
        'citoyen_id' => $citoyen->getKey(),
        'description' => 'Signalement de test',
        'statut' => 'en_attente',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->actingAs($gestionnaire)
        ->delete(route('dashboard.zones.destroy', $zone))
        ->assertRedirect(route('dashboard.zones.index'))
        ->assertSessionHas('error');

    $this->assertDatabaseHas('zones', [
        'id' => $zone->getKey(),
        'actif' => true,
    ]);
});

test('an empty zone is soft deleted and deactivated', function () {
    $gestionnaire = gestionnaireForZoneTest();
    $zone = Zone::create(['nom' => 'Zone D', 'description' => null, 'actif' => true]);

    $this->actingAs($gestionnaire)
        ->delete(route('dashboard.zones.destroy', $zone))
        ->assertRedirect(route('dashboard.zones.index'))
        ->assertSessionHas('success');

    $this->assertSoftDeleted('zones', ['id' => $zone->getKey()]);
    $this->assertDatabaseHas('zones', [
        'id' => $zone->getKey(),
        'actif' => false,
    ]);
});
