<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Point de collecte habituel enregistré par un citoyen (fonctionnalité Could).
 * Table poubelles, soft delete (MLD, RM-14).
 */
class Poubelle extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * user_id est volontairement absent : le contrôleur l'assigne depuis
     * l'utilisateur authentifié (RM-14, une poubelle appartient à un seul citoyen).
     */
    protected $fillable = [
        'libelle',
        'latitude',
        'longitude',
        'actif',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'actif' => 'boolean',
        ];
    }

    /**
     * Citoyen propriétaire de la poubelle.
     */
    public function proprietaire(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Signalements qui référencent cette poubelle.
     */
    public function signalements(): HasMany
    {
        return $this->hasMany(Signalement::class);
    }
}
