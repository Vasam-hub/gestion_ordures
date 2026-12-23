<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Journal d'audit : trace des actions sensibles (04_RBAC.md).
 * Table audit_logs, jamais supprimée, en lecture seule via l'API (MLD).
 */
class AuditLog extends Model
{
    use HasFactory;

    /**
     * Le journal est immuable : pas de updated_at. created_at est rempli par
     * la base (useCurrent dans la migration), pas par Laravel.
     */
    public $timestamps = false;

    /**
     * Écrit uniquement par le code serveur, jamais depuis le body d'une requête.
     */
    protected $fillable = [
        'user_id',
        'action',
        'entite',
        'entite_id',
        'statut_http',
        'details',
        'ip_address',
    ];

    protected function casts(): array
    {
        return [
            'details' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /**
     * Utilisateur à l'origine de l'action (null si le compte a été supprimé).
     */
    public function utilisateur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
