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
        Schema::create('modeles_etiquettes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proprietaite_id')->constrained('proprietaites')->cascadeOnDelete();
            $table->string('type', 40);
            $table->string('nom', 100);
            $table->decimal('largeur', 6, 1); // millimètres
            $table->decimal('hauteur', 6, 1);
            $table->unsignedSmallInteger('copies')->default(1);
            $table->boolean('defaut')->default(false);
            $table->json('elements');
            $table->timestamps();
            $table->unique(['proprietaite_id', 'type', 'nom']);
        });

        Schema::create('postes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proprietaite_id')->constrained('proprietaites')->cascadeOnDelete();
            $table->foreignId('service_id')->nullable()->constrained('services')->nullOnDelete();
            $table->string('nom', 100);
            $table->timestamps();
            $table->unique(['proprietaite_id', 'nom']);
        });

        Schema::create('imprimantes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proprietaite_id')->constrained('proprietaites')->cascadeOnDelete();
            $table->string('nom', 100);
            $table->string('mode', 20); // navigateur, zpl, pdf
            $table->string('adresse', 45)->nullable();
            $table->unsignedSmallInteger('port')->default(9100);
            $table->unsignedSmallInteger('resolution')->default(203); // points par pouce
            $table->string('emplacement')->nullable();
            $table->boolean('actif')->default(true);
            $table->timestamps();
            $table->unique(['proprietaite_id', 'nom']);
        });

        Schema::create('affectations_impression', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proprietaite_id')->constrained('proprietaites')->cascadeOnDelete();
            $table->foreignId('imprimante_id')->constrained('imprimantes')->cascadeOnDelete();
            $table->foreignId('poste_id')->nullable()->constrained('postes')->cascadeOnDelete(); // vide : tous les postes
            $table->string('module', 40)->nullable(); // vide : tous les modules
            $table->string('objet', 60)->nullable(); // etiquette:patient, document:facture ; vide : tout le module
        });

        Schema::create('impressions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proprietaite_id')->constrained('proprietaites')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('imprimante_id')->nullable()->constrained('imprimantes')->nullOnDelete();
            $table->foreignId('poste_id')->nullable()->constrained('postes')->nullOnDelete();
            $table->string('objet', 60);
            $table->unsignedBigInteger('sujet_id');
            $table->unsignedSmallInteger('copies')->default(1);
            $table->string('statut', 20);
            $table->timestamp('created_at')->nullable();
            $table->index(['proprietaite_id', 'created_at']);
        });
    }

    public function down(): void
    {
        foreach (['impressions', 'affectations_impression', 'imprimantes', 'postes', 'modeles_etiquettes'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
