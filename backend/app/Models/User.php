<?php

namespace App\Models;

use App\Enums\RoleUtilisateur;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

/**
 * Personne inscrite dans le système, avec un rôle parmi citoyen, collecteur
 * et gestionnaire (D3). Table users, soft delete (MLD).
 * Le nom anglais est une exception documentée du glossaire.
 */
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    /**
     * role et organisation_id sont volontairement absents : le rôle n'est jamais
     * assignable depuis le body d'une requête (RM-22). Les contrôleurs les
     * assignent explicitement. Idem pour actif et last_login_at.
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'deleted_at' => 'datetime',
            'password' => 'hashed',
            'role' => RoleUtilisateur::class,
            'actif' => 'boolean',
        ];
    }

    /**
     * Organisation de rattachement, facultative (D5).
     */
    public function organisation(): BelongsTo
    {
        return $this->belongsTo(Organisation::class);
    }

    /**
     * Zones affectées à ce collecteur (relation N-N, RM-06).
     * Le pivot ne suit pas la convention Laravel : on précise son nom.
     */
    public function zones(): BelongsToMany
    {
        return $this->belongsToMany(Zone::class, 'zone_collecteur', 'user_id', 'zone_id')
            ->withTimestamps();
    }

    /**
     * Signalements créés par ce citoyen (RM-02).
     */
    public function signalements(): HasMany
    {
        return $this->hasMany(Signalement::class, 'citoyen_id');
    }

    /**
     * Signalements dont ce collecteur ou gestionnaire a validé la collecte (RM-11).
     */
    public function signalementsCollectes(): HasMany
    {
        return $this->hasMany(Signalement::class, 'collecte_par');
    }

    /**
     * Poubelles enregistrées par ce citoyen (fonctionnalité Could, RM-14).
     */
    public function poubelles(): HasMany
    {
        return $this->hasMany(Poubelle::class);
    }
}
