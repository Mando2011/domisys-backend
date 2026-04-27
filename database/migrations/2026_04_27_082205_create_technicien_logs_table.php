<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('technicien_logs', function (Blueprint $table) {
            $table->id();

            // Technicien concerné
            $table->unsignedBigInteger('technicien_id');

            // Type d’action
            $table->string('action'); 
            // ex: statut_change, position_update, intervention_start, intervention_finish

            // Valeurs avant/après (optionnel mais puissant)
            $table->json('details')->nullable();

            $table->timestamps();

            $table->foreign('technicien_id')
                ->references('id')
                ->on('techniciens')
                ->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('technicien_logs');
    }
};
