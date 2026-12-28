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
        Schema::create('salles_bloc', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proprietaite_id')->constrained('proprietaites')->cascadeOnDelete();
            $table->foreignId('service_id')->nullable()->constrained('services')->nullOnDelete();
            $table->string('nom', 80);
            $table->boolean('actif')->default(true);
            $table->timestamps();
            $table->unique(['proprietaite_id', 'nom']);
        });

        Schema::create('interventions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proprietaite_id')->constrained('proprietaites')->cascadeOnDelete();
            $table->string('numero', 40);
            $table->foreignId('patient_id')->constrained('patients');
            $table->foreignId('salle_id')->constrained('salles_bloc');
            $table->foreignId('chirurgien_id')->constrained('users');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('intitule');
            $table->string('type', 30);
            $table->boolean('urgente')->default(false);
            $table->string('anesthesie', 30)->nullable();
            $table->dateTime('debut');
            $table->dateTime('fin'); // prévue, puis réelle
            $table->dateTime('commencee_le')->nullable();
            $table->string('statut', 20)->default('Programmée');
            $table->json('preparation')->nullable();
            $table->json('controles')->nullable(); // liste de l'OMS, signée phase par phase
            $table->text('compte_rendu')->nullable();
            $table->text('consignes')->nullable(); // après l'opération
            $table->string('motif_annulation')->nullable();
            $table->dateTime('valide_le')->nullable();
            $table->foreignId('valide_par_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['proprietaite_id', 'numero']);
            $table->index(['proprietaite_id', 'debut']);
            $table->index(['salle_id', 'debut']);
            $table->index(['chirurgien_id', 'debut']);
            $table->index('patient_id');
        });

        Schema::create('intervention_user', function (Blueprint $table) {
            $table->foreignId('intervention_id')->constrained('interventions')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users');
            $table->string('fonction', 40);
            $table->primary(['intervention_id', 'user_id']);
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('intervention_user');
        Schema::dropIfExists('interventions');
        Schema::dropIfExists('salles_bloc');
    }
};
