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
               Schema::create('signalements', function (Blueprint $table) {
            $table->id();
            // RESTRICT : une zone ou un citoyen référencé ne peut pas être supprimé
            // (RM-01, RM-02, RM-12, RM-13).
            $table->foreignId('zone_id')->constrained('zones')->restrictOnDelete();
            $table->foreignId('citoyen_id')->constrained('users')->restrictOnDelete();
            $table->text('description')->nullable();
            // VARCHAR et non ENUM : le cast PHP StatutSignalement porte les valeurs
            // (en_attente, en_cours, collecte). Les transitions (RM-04, RM-10)
            // sont contrôlées côté application.
            $table->string('statut', 20)->default('en_attente');
            // Position facultative, copiée de la poubelle à la création (RM-16).
            // Bornes validées côté application (RM-17).
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            // SET NULL : supprimer la poubelle ne supprime pas le signalement (RM-18).
            $table->foreignId('poubelle_id')->nullable()->constrained('poubelles')->nullOnDelete();
            // Trace de la validation (RM-11). Pas de contrainte sur le rôle :
            // la vérification est faite par la Policy et le contrôleur.
            $table->foreignId('collecte_par')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('collecte_at')->nullable();
            $table->timestamps();

            $table->index(['zone_id', 'statut']);
            $table->index('statut');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('signalements');
    }
};
