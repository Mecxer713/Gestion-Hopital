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
        Schema::create('demandes_imagerie', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proprietaite_id')->constrained();
            $table->foreignId('patient_id')->index()->constrained();
            $table->string('num_demande', 30);
            $table->string('modalite', 30);
            $table->string('region');
            $table->text('indication');
            $table->boolean('urgent')->default(false);
            $table->string('statut', 20)->default('Demandé'); // Demandé, Réalisé, Interprété
            $table->string('prescripteur');
            $table->dateTime('realise_le')->nullable();
            $table->text('compte_rendu')->nullable();
            $table->text('conclusion')->nullable();
            $table->foreignId('interprete_par_id')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('interprete_le')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['proprietaite_id', 'num_demande']);
            $table->index(['proprietaite_id', 'statut']);
        });

        Schema::create('images_imagerie', function (Blueprint $table) {
            $table->id();
            $table->foreignId('demande_id')->index()->constrained('demandes_imagerie')->cascadeOnDelete();
            $table->string('nom');
            $table->string('chemin');
            $table->string('type', 20); // image, pdf, dicom
            $table->unsignedBigInteger('taille');
            $table->string('empreinte', 64); // SHA-256, pour vérifier que le fichier n'a pas changé
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('images_imagerie');
        Schema::dropIfExists('demandes_imagerie');
    }
};
