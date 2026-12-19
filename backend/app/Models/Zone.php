<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Secteur géographique de collecte.
 * Table zones, soft delete (MLD, D6). Le nom est unique, insensible à la casse (RM-07).
 */
class Zone extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'nom',
        'description',
        'actif',
    ];

    protected function casts(): array
    {
        return [
            'actif' => 'boolean',
        ];
    }

    /**
     * Signalements rattachés à cette zone.
     */
    public function signalements(): HasMany
    {
        return $this->hasMany(Signalement::class);
    }

    /**
     * Collecteurs affectés à cette zone (relation N-N, RM-06).
     * Le pivot ne suit pas la convention Laravel : on précise son nom.
     */
    public function collecteurs(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'zone_collecteur', 'zone_id', 'user_id')
            ->withTimestamps();
    }
}
