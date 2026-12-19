<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
                Schema::create('zone_collecteur', function (Blueprint $table) {
            $table->id();
            // CASCADE autorisé : table pivot, sans valeur historique propre (MLD).
            // Retirer une affectation supprime simplement la ligne.
            $table->foreignId('zone_id')->constrained('zones')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            // Un collecteur ne peut être affecté qu'une fois à une même zone (RM-06).
            $table->unique(['zone_id', 'user_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('zone_collecteur');
    }
};
