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
        Schema::create('visites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proprietaite_id')->constrained('proprietaites')->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained('patients');
            $table->string('numero', 40);
            $table->string('type', 30);
            $table->foreignId('service_id')->nullable()->constrained('services')->nullOnDelete();
            $table->foreignId('medecin_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('motif', 500);
            $table->string('mode_arrivee', 40)->nullable();
            $table->string('accompagnant')->nullable();
            $table->string('statut', 20)->default('En cours');
            $table->string('issue', 40)->nullable();
            $table->dateTime('arrivee_le');
            $table->dateTime('sortie_le')->nullable();
            $table->timestamps();
            $table->unique(['proprietaite_id', 'numero']);
            $table->index(['proprietaite_id', 'statut', 'arrivee_le']);
            $table->index(['patient_id', 'statut']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visites');
    }
};
