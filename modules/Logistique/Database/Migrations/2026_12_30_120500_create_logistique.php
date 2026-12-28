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
        Schema::create('equipements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proprietaite_id')->constrained('proprietaites')->cascadeOnDelete();
            $table->foreignId('service_id')->nullable()->constrained('services')->nullOnDelete();
            $table->string('code', 60);
            $table->string('nom');
            $table->string('categorie', 40);
            $table->string('marque')->nullable();
            $table->string('modele')->nullable();
            $table->string('numero_serie')->nullable();
            $table->date('acquis_le')->nullable();
            $table->date('garantie_fin')->nullable();
            $table->unsignedSmallInteger('entretien_mois')->nullable(); // tous les combien de mois
            $table->string('statut', 20)->default('En service');
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['proprietaite_id', 'code']);
        });

        Schema::create('maintenances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proprietaite_id')->constrained('proprietaites')->cascadeOnDelete();
            $table->foreignId('equipement_id')->constrained('equipements')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('type', 20);
            $table->string('description', 1000);
            $table->date('prevue_le');
            $table->date('faite_le')->nullable();
            $table->string('intervenant')->nullable();
            $table->string('resultat', 1000)->nullable();
            $table->decimal('cout', 12, 2)->nullable();
            $table->timestamps();
            $table->index(['proprietaite_id', 'faite_le', 'prevue_le']);
        });

        Schema::create('demandes_materiel', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proprietaite_id')->constrained('proprietaites')->cascadeOnDelete();
            $table->foreignId('service_id')->nullable()->constrained('services')->nullOnDelete();
            $table->foreignId('user_id')->constrained('users');
            $table->string('numero', 40);
            $table->string('statut', 20)->default('En attente');
            $table->string('note', 500)->nullable();
            $table->string('reponse', 500)->nullable();
            $table->foreignId('traitee_par_id')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('traitee_le')->nullable();
            $table->timestamps();
            $table->unique(['proprietaite_id', 'numero']);
        });

        Schema::create('demande_materiel_lignes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('demande_materiel_id')->constrained('demandes_materiel')->cascadeOnDelete();
            $table->foreignId('produit_id')->constrained('produits');
            $table->unsignedInteger('demandee');
            $table->unsignedInteger('servie')->default(0);
        });
    }

    public function down(): void
    {
        foreach (['demande_materiel_lignes', 'demandes_materiel', 'maintenances', 'equipements'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
