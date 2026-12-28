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
        Schema::create('verifications_droits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proprietaite_id')->constrained('proprietaites')->cascadeOnDelete();
            $table->foreignId('couverture_id')->constrained('couvertures')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('statut', 20);
            $table->string('reference', 100)->nullable();
            $table->string('note', 500)->nullable();
            $table->timestamps();
        });

        Schema::create('prises_en_charge', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proprietaite_id')->constrained('proprietaites')->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained('patients');
            $table->foreignId('entreprise_id')->constrained('entreprises');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('objet', 500);
            $table->decimal('montant_demande', 14, 2)->nullable();
            $table->decimal('montant_accorde', 14, 2)->nullable();
            $table->string('devise', 3);
            $table->string('statut', 20)->default('Demandé');
            $table->string('reference', 100)->nullable();
            $table->date('expire_le')->nullable();
            $table->string('reponse', 500)->nullable();
            $table->timestamps();
            $table->index(['proprietaite_id', 'statut']);
            $table->index('patient_id');
        });

        Schema::create('connexions_payeurs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proprietaite_id')->constrained('proprietaites')->cascadeOnDelete();
            $table->foreignId('entreprise_id')->unique()->constrained('entreprises')->cascadeOnDelete();
            $table->string('url', 500);
            $table->text('jeton')->nullable(); // chiffré
            $table->boolean('actif')->default(true);
            $table->timestamps();
        });

        Schema::create('transmissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proprietaite_id')->constrained('proprietaites')->cascadeOnDelete();
            $table->foreignId('releve_entreprise_id')->constrained('releves_entreprise')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('canal', 20);
            $table->string('statut', 20);
            $table->string('reference', 100)->nullable();
            $table->string('message', 500)->nullable();
            $table->timestamps();
        });

        Schema::create('rejets_payeurs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proprietaite_id')->constrained('proprietaites')->cascadeOnDelete();
            $table->foreignId('releve_entreprise_id')->nullable()->constrained('releves_entreprise')->nullOnDelete();
            $table->foreignId('facture_id')->constrained('factures');
            $table->unsignedBigInteger('facture_payeur_id')->nullable()->index(); // vide une fois la part rendue au patient
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('montant', 14, 2);
            $table->string('devise', 3);
            $table->string('motif', 500);
            $table->string('statut', 30)->default('À traiter');
            $table->string('note', 500)->nullable();
            $table->timestamps();
            $table->index(['proprietaite_id', 'statut']);
        });
    }

    public function down(): void
    {
        foreach (['rejets_payeurs', 'transmissions', 'connexions_payeurs', 'prises_en_charge', 'verifications_droits'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
