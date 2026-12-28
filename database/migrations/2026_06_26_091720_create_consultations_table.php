<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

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
        Schema::create('consultations', function (Blueprint $table) {
            $table->id();
            $table->string('numF');
            $table->date('dateCreation');
            $table->string('nomComplet');
            $table->integer('age');
            $table->string('adresse');
            $table->string('poids');
            $table->string('temperature');
            $table->float('taille');
            $table->string('observation');
            $table->dateTime('dateProchaine');
            $table->integer('numP');
            $table->foreignId('proprietaite_id')->constrained();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('consultations');
    }
};
