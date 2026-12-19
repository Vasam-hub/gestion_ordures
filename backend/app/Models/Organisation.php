<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Structure qui emploie ou regroupe des utilisateurs (mairie, entreprise, PME).
 * Table organisations, soft delete (MLD, D5).
 */
class Organisation extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'nom',
        'type',
        'email',
        'telephone',
        'adresse',
        'actif',
    ];

    protected function casts(): array
    {
        return [
            'actif' => 'boolean',
        ];
    }

    /**
     * Utilisateurs rattachés à cette organisation.
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
