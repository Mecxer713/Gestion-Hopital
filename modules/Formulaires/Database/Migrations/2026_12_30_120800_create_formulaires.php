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
        Schema::create('formulaires', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proprietaite_id')->constrained('proprietaites')->cascadeOnDelete();
            $table->string('cle', 40)->nullable(); // fiche standard, vide pour une fiche de l'hôpital
            $table->string('titre', 150);
            $table->string('description', 500)->nullable();
            $table->boolean('clinique')->default(true);
            $table->boolean('actif')->default(true);
            $table->json('champs');
            $table->timestamps();
            $table->unique(['proprietaite_id', 'cle']);
        });

        Schema::create('fiches_patient', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proprietaite_id')->constrained('proprietaites')->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained('patients');
            $table->foreignId('formulaire_id')->nullable()->constrained('formulaires')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('titre', 150);
            $table->boolean('clinique')->default(true);
            $table->json('champs'); // copie du modèle : une fiche remplie ne change pas avec lui
            $table->json('valeurs')->nullable();
            $table->dateTime('valide_le')->nullable();
            $table->foreignId('valide_par_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['patient_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fiches_patient');
        Schema::dropIfExists('formulaires');
    }
};
