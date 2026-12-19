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
               Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            // SET NULL : le journal survit à la suppression d'un utilisateur.
            // L'index de cette clé étrangère est créé automatiquement.
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            // Exemples : signalement.create, signalement.statut.update, zone.manage.
            $table->string('action', 100);
            $table->string('entite', 100);
            $table->unsignedBigInteger('entite_id')->nullable();
            $table->unsignedSmallInteger('statut_http')->nullable();
            // Contexte libre (ancienne valeur, nouvelle valeur, motif).
            $table->json('details')->nullable();
            // 45 caractères : couvre IPv4 et IPv6.
            $table->string('ip_address', 45)->nullable();
            // created_at seul : le journal est immuable, pas de updated_at (MLD).
            $table->timestamp('created_at')->nullable()->useCurrent();

            $table->index(['entite', 'entite_id']);
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
