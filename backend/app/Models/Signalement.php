<?php

namespace App\Models;

use App\Enums\StatutSignalement;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Déclaration d'une poubelle pleine faite par un citoyen.
 * Table signalements. Jamais supprimé, ni logiquement ni physiquement (MLD).
 */
class Signalement extends Model
{
    use HasFactory;

    /**
     * Seuls les champs fournis par le citoyen sont assignables en masse.
     * Sont assignés par le serveur, jamais depuis le body de la requête :
     * - citoyen_id : utilisateur authentifié (RM-02)
     * - statut : défaut en_attente, puis transitions contrôlées (RM-04, RM-09, RM-10)
     * - collecte_par, collecte_at : renseignés au passage à collecte (RM-11)
     */
    protected $fillable = [
        'zone_id',
        'description',
        'latitude',
        'longitude',
        'poubelle_id',
    ];

    protected function casts(): array
    {
        return [
            'statut' => StatutSignalement::class,
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'collecte_at' => 'datetime',
        ];
    }

    /**
     * Zone du signalement (obligatoire, RM-01).
     */
    public function zone(): BelongsTo
    {
        return $this->belongsTo(Zone::class);
    }

    /**
     * Citoyen auteur du signalement (RM-02).
     */
    public function citoyen(): BelongsTo
    {
        return $this->belongsTo(User::class, 'citoyen_id');
    }

    /**
     * Collecteur ou gestionnaire qui a validé la collecte (RM-11).
     */
    public function collectePar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'collecte_par');
    }

    /**
     * Poubelle référencée, si le citoyen en a choisi une (RM-15).
     */
    public function poubelle(): BelongsTo
    {
        return $this->belongsTo(Poubelle::class);
    }
}
