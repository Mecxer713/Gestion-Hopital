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
    public function up(): void
    {
        Schema::create('passages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proprietaite_id')->constrained();
            $table->string('file', 20);
            $table->date('jour');
            $table->string('numero', 10); // numéro d'appel, repart de 1 chaque jour
            $table->foreignId('patient_id')->nullable()->constrained();
            $table->string('identite_provisoire')->nullable(); // patient inconscient ou sans papiers
            $table->string('motif', 1000);
            $table->unsignedTinyInteger('niveau')->nullable();
            $table->json('constantes')->nullable();
            $table->string('statut', 20)->default('En attente');
            $table->dateTime('arrive_le');
            $table->dateTime('trie_le')->nullable();
            $table->dateTime('appele_le')->nullable();
            $table->string('salle', 50)->nullable();
            $table->dateTime('pris_en_charge_le')->nullable();
            $table->foreignId('soignant_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('orientation', 40)->nullable();
            $table->text('compte_rendu')->nullable();
            $table->dateTime('sorti_le')->nullable();
            $table->timestamps();
            $table->unique(['proprietaite_id', 'jour', 'numero']);
            $table->index(['proprietaite_id', 'statut']);
            $table->index('patient_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('passages');
    }
};
