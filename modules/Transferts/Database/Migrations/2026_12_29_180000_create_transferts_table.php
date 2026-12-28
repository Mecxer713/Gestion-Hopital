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
        Schema::create('transferts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proprietaite_id')->constrained(); // hôpital qui envoie
            $table->foreignId('destination_id')->constrained('proprietaites');
            $table->foreignId('patient_id')->constrained();
            $table->foreignId('patient_destination_id')->nullable()->constrained('patients');
            $table->string('service')->nullable();
            $table->text('motif');
            $table->boolean('urgent')->default(false);
            $table->string('base_accord', 30); // Accord du patient, Urgence vitale
            $table->longText('dossier'); // copie chiffrée, figée au moment de l'envoi
            $table->string('medecin');
            $table->string('statut', 20)->default('Envoyé');
            $table->text('reponse')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('repondu_par_id')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('repondu_le')->nullable();
            $table->timestamps();
            $table->index(['proprietaite_id', 'statut']);
            $table->index(['destination_id', 'statut']);
            $table->index('patient_id');
            $table->index('patient_destination_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transferts');
    }
};
