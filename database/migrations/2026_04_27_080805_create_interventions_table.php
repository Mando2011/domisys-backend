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
        Schema::create('interventions', function (Blueprint $table) {
            $table->id();

            // Client concerné
            $table->unsignedBigInteger('client_id');

            // Technicien assigné
            $table->unsignedBigInteger('technicien_id')->nullable();

            // Informations intervention
            $table->string('statut')->default('planifiee'); 
            // planifiee | en_cours | terminee | annulee

            $table->dateTime('date_intervention')->nullable();
            $table->string('adresse');
            $table->text('description')->nullable();

            $table->timestamps();

            // Clés étrangères
            $table->foreign('client_id')->references('id')->on('clients')->onDelete('cascade');
            $table->foreign('technicien_id')->references('id')->on('techniciens')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('interventions');
    }
};
