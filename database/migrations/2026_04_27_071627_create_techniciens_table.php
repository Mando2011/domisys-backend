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
        Schema::create('techniciens', function (Blueprint $table) {
            $table->id();

            // Liaison avec la table users
            $table->unsignedBigInteger('user_id')->unique();

            // Informations du technicien
            $table->string('nom');
            $table->string('prenom');
            $table->string('telephone')->nullable();
            $table->string('specialite')->nullable();

            // Statut du technicien
            // disponible | en_intervention | pause | hors_ligne
            $table->string('statut')->default('disponible');

            $table->timestamps();

            // Clé étrangère
            $table->foreign('user_id')
                  ->references('id')
                  ->on('users')
                  ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('techniciens');
    }
};
