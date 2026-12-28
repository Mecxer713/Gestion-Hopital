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
        Schema::create('resultat_labos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('examen_labo_id')->constrained()->cascadeOnDelete();
            $table->string('parametre'); // ex: Globules rouges, Glycémie
            $table->string('valeur');
            $table->string('unite')->nullable();
            $table->string('valeur_reference')->nullable();
            $table->text('interpretation')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('resultat_labos');
    }
};
