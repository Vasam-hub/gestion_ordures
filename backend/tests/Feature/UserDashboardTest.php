<?php

use App\Enums\RoleUtilisateur;
use App\Models\User;
use App\Models\Zone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

function gestionnaireForUserTest(): User
{
    return User::factory()->create([
        'role' => RoleUtilisateur::Gestionnaire,
        'actif' => true,
    ]);
}

function zoneForUserTest(string $nom): Zone
{
    return Zone::create([
        'nom' => $nom,
        'description' => null,
        'actif' => true,
    ]);
}

test('a gestionnaire can list user accounts', function () {
    $gestionnaire = gestionnaireForUserTest();

    $this->actingAs($gestionnaire)
        ->get(route('dashboard.users.index'))
        ->assertOk()
        ->assertSee('Comptes')
        ->assertSee($gestionnaire->name);
});

test('a gestionnaire can create a collector with two zones', function () {
    $gestionnaire = gestionnaireForUserTest();
    $zoneA = zoneForUserTest('Zone A');
    $zoneB = zoneForUserTest('Zone B');

    $this->actingAs($gestionnaire)
        ->post(route('dashboard.users.store'), [
            'name' => 'Collecteur Test',
            'email' => 'collecteur.test@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => RoleUtilisateur::Collecteur->value,
            'organisation_id' => null,
            'zone_ids' => [$zoneA->getKey(), $zoneB->getKey()],
        ])
        ->assertRedirect(route('dashboard.users.index'))
        ->assertSessionHas('success');

    $user = User::query()->where('email', 'collecteur.test@example.com')->firstOrFail();

    expect($user->role)->toBe(RoleUtilisateur::Collecteur)
        ->and($user->actif)->toBeTrue()
        ->and($user->zones()->pluck('zones.id')->sort()->values()->all())
        ->toBe([$zoneA->getKey(), $zoneB->getKey()]);
});

test('a gestionnaire can create a manager account', function () {
    $gestionnaire = gestionnaireForUserTest();

    $this->actingAs($gestionnaire)
        ->post(route('dashboard.users.store'), [
            'name' => 'Deuxième Gestionnaire',
            'email' => 'second.manager@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => RoleUtilisateur::Gestionnaire->value,
            'organisation_id' => null,
        ])
        ->assertRedirect(route('dashboard.users.index'));

    $this->assertDatabaseHas('users', [
        'email' => 'second.manager@example.com',
        'role' => RoleUtilisateur::Gestionnaire->value,
        'actif' => true,
    ]);
});

test('citizen role is rejected for dashboard account creation', function () {
    $gestionnaire = gestionnaireForUserTest();

    $this->actingAs($gestionnaire)
        ->postJson(route('dashboard.users.store'), [
            'name' => 'Citoyen Test',
            'email' => 'citoyen.test@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => RoleUtilisateur::Citoyen->value,
        ])
        ->assertUnprocessable();

    $this->assertDatabaseMissing('users', ['email' => 'citoyen.test@example.com']);
});

test('duplicate email is rejected', function () {
    $gestionnaire = gestionnaireForUserTest();
    User::factory()->create(['email' => 'used@example.com']);

    $this->actingAs($gestionnaire)
        ->postJson(route('dashboard.users.store'), [
            'name' => 'Compte Test',
            'email' => 'used@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => RoleUtilisateur::Collecteur->value,
        ])
        ->assertUnprocessable();
});

test('an unknown zone rolls back account creation', function () {
    $gestionnaire = gestionnaireForUserTest();

    $this->actingAs($gestionnaire)
        ->postJson(route('dashboard.users.store'), [
            'name' => 'Collecteur Test',
            'email' => 'rollback@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => RoleUtilisateur::Collecteur->value,
            'zone_ids' => [999999],
        ])
        ->assertUnprocessable();

    $this->assertDatabaseMissing('users', ['email' => 'rollback@example.com']);
});

test('role modification is rejected', function () {
    $gestionnaire = gestionnaireForUserTest();
    $collecteur = User::factory()->create([
        'role' => RoleUtilisateur::Collecteur,
        'actif' => true,
    ]);

    $this->actingAs($gestionnaire)
        ->patchJson(route('dashboard.users.update', $collecteur), [
            'name' => $collecteur->name,
            'actif' => true,
            'role' => RoleUtilisateur::Gestionnaire->value,
        ])
        ->assertUnprocessable();

    $this->assertDatabaseHas('users', [
        'id' => $collecteur->getKey(),
        'role' => RoleUtilisateur::Collecteur->value,
    ]);
});

test('the last active manager cannot be deactivated', function () {
    $gestionnaire = gestionnaireForUserTest();

    $this->actingAs($gestionnaire)
        ->patchJson(route('dashboard.users.update', $gestionnaire), [
            'name' => $gestionnaire->name,
            'actif' => false,
            'organisation_id' => null,
        ])
        ->assertUnprocessable();

    $this->assertDatabaseHas('users', [
        'id' => $gestionnaire->getKey(),
        'actif' => true,
    ]);
});

test('a manager cannot self deactivate', function () {
    $gestionnaire = gestionnaireForUserTest();

    $this->actingAs($gestionnaire)
        ->deleteJson(route('dashboard.users.destroy', $gestionnaire))
        ->assertUnprocessable();

    $this->assertDatabaseHas('users', [
        'id' => $gestionnaire->getKey(),
        'actif' => true,
    ]);
});

test('a citizen with reports is soft deleted without hard deletion', function () {
    $gestionnaire = gestionnaireForUserTest();
    $citoyen = User::factory()->create([
        'role' => RoleUtilisateur::Citoyen,
        'actif' => true,
    ]);
    $zone = zoneForUserTest('Zone A');

    DB::table('signalements')->insert([
        'zone_id' => $zone->getKey(),
        'citoyen_id' => $citoyen->getKey(),
        'description' => 'Signalement de test',
        'statut' => 'en_attente',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->actingAs($gestionnaire)
        ->delete(route('dashboard.users.destroy', $citoyen))
        ->assertRedirect(route('dashboard.users.index'));

    $this->assertSoftDeleted('users', ['id' => $citoyen->getKey()]);
    $this->assertDatabaseHas('users', [
        'id' => $citoyen->getKey(),
        'actif' => false,
    ]);
});

test('account filters are applied', function () {
    $gestionnaire = gestionnaireForUserTest();
    $collecteur = User::factory()->create([
        'role' => RoleUtilisateur::Collecteur,
        'actif' => true,
    ]);

    $this->actingAs($gestionnaire)
        ->get(route('dashboard.users.index', [
            'role' => RoleUtilisateur::Collecteur->value,
            'actif' => 'true',
        ]))
        ->assertOk()
        ->assertSee($collecteur->name)
        ->assertViewHas('users', function ($users) use ($collecteur): bool {
            return $users->count() === 1
                && $users->first()->is($collecteur);
        });
});
