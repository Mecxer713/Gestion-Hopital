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
        Schema::create('grossesses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proprietaite_id')->constrained();
            $table->foreignId('patient_id')->constrained();
            $table->date('dernieres_regles')->nullable();
            $table->date('terme_prevu');
            $table->unsignedTinyInteger('gestite')->nullable();
            $table->unsignedTinyInteger('parite')->nullable();
            $table->text('risques')->nullable();
            $table->string('statut', 20)->default('En cours');
            $table->string('motif_fin')->nullable();
            $table->timestamps();
            $table->index(['proprietaite_id', 'statut', 'terme_prevu']);
            $table->index('patient_id');
        });

        Schema::create('suivis_grossesse', function (Blueprint $table) {
            $table->id();
            $table->foreignId('grossesse_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20)->default('Prénatale');
            $table->date('date');
            $table->decimal('poids', 5, 2)->nullable();
            $table->unsignedSmallInteger('ta_systolique')->nullable();
            $table->unsignedSmallInteger('ta_diastolique')->nullable();
            $table->unsignedTinyInteger('hauteur_uterine')->nullable();
            $table->unsignedSmallInteger('coeur_foetal')->nullable();
            $table->string('albuminurie', 20)->nullable();
            $table->text('observations')->nullable();
            $table->date('prochaine_visite')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('accouchements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proprietaite_id')->constrained();
            $table->foreignId('grossesse_id')->unique()->constrained();
            $table->dateTime('date');
            $table->string('mode', 30);
            $table->string('etat_mere', 30);
            $table->unsignedSmallInteger('pertes_sang')->nullable(); // ml
            $table->text('complications')->nullable();
            $table->string('praticien');
            $table->timestamps();
            $table->index(['proprietaite_id', 'date']);
        });

        Schema::create('nouveau_nes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('accouchement_id')->constrained()->cascadeOnDelete();
            $table->foreignId('patient_id')->nullable()->constrained(); // dossier de l'enfant, s'il est né vivant
            $table->unsignedTinyInteger('rang');
            $table->string('sexe', 1);
            $table->string('etat', 20);
            $table->unsignedSmallInteger('poids'); // grammes
            $table->unsignedTinyInteger('taille')->nullable(); // cm
            $table->unsignedTinyInteger('apgar_1')->nullable();
            $table->unsignedTinyInteger('apgar_5')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['nouveau_nes', 'accouchements', 'suivis_grossesse', 'grossesses'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
