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
        Schema::create('soins_planifies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proprietaite_id')->constrained('proprietaites')->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained('patients');
            $table->foreignId('ordonnance_ligne_id')->nullable()->constrained('ordonnance_lignes')->nullOnDelete();
            $table->uuid('serie');
            $table->string('type', 30);
            $table->string('libelle');
            $table->string('consigne', 500)->nullable();
            $table->dateTime('prevu_le');
            $table->string('statut', 20)->default('À faire');
            $table->dateTime('fait_le')->nullable();
            $table->foreignId('fait_par_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('commentaire', 500)->nullable();
            $table->timestamps();
            $table->index(['proprietaite_id', 'statut', 'prevu_le']);
            $table->index(['patient_id', 'prevu_le']);
        });

        Schema::create('releves_constantes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proprietaite_id')->constrained('proprietaites')->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained('patients');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->json('mesures');
            $table->string('note', 500)->nullable();
            $table->dateTime('pris_le');
            $table->timestamps();
            $table->index(['patient_id', 'pris_le']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('releves_constantes');
        Schema::dropIfExists('soins_planifies');
    }
};
