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
        // Créée avant « users » et les tables métier, qui la référencent (MySQL l'exige).
        // Les bases installées avec l'ancien ordre possèdent déjà la table.
        if (Schema::hasTable('proprietaites')) {
            return;
        }

        Schema::create('proprietaites', function (Blueprint $table) {
            $table->id();
            $table->date('dateCreation');
            $table->string('nom_firme');
            $table->string('adresse');
            $table->string('telephone');
            $table->string('logo');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('proprietaites');
    }
};
