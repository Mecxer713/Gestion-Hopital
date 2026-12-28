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
        Schema::create('produits', function (Blueprint $table) {
            $table->id();
            $table->string('id_prod')->unique();
            $table->string('designation_prod');
            $table->string('unite_mesure');
            $table->string('prix_unitaire');
            $table->string('quantite');
            $table->string('date_expiration');
            $table->string('nom_fournisseur');
            $table->string('localisation');
            $table->string('seuil_min');
            $table->string('seuil_max');
            $table->foreignId('proprietaite_id')->constrained();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('produits');
    }
};
