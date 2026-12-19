<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table organisations (MLD, D5).
 *
 * Le préfixe 0001_01_01_000000 est volontaire : à préfixe égal, l'ordre
 * alphabétique place "organisations" avant "users", dont la clé étrangère
 * organisation_id en dépend.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organisations', function (Blueprint $table) {
            $table->id();
            $table->string('nom', 150)->unique();
            // VARCHAR et non ENUM : valeurs indicatives (mairie, entreprise, autre),
            // extensibles sans migration.
            $table->string('type', 30)->nullable();
            $table->string('email', 150)->nullable();
            $table->string('telephone', 30)->nullable();
            $table->text('adresse')->nullable();
            $table->boolean('actif')->default(true);
            $table->softDeletes();
            $table->timestamps();

            $table->index('actif');
            $table->index('deleted_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('organisations');
    }
};
