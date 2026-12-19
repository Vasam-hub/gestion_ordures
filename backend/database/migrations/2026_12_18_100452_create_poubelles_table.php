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
               Schema::create('poubelles', function (Blueprint $table) {
            $table->id();
            // CASCADE (MLD, RM-14) : les poubelles d'un citoyen disparaissent avec lui.
            // L'index de cette clé étrangère est créé automatiquement.
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('libelle', 100);
            // DECIMAL(10, 7) : précision d'environ un centimètre.
            // Les bornes (-90/90, -180/180) sont validées côté application (RM-17).
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->boolean('actif')->default(true);
            $table->softDeletes();
            $table->timestamps();

            $table->index('actif');
            $table->index('deleted_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('poubelles');
    }
};
