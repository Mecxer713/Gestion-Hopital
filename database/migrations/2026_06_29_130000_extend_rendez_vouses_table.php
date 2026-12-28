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
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Étendre l'enum statut (SQLite ne supporte pas ALTER COLUMN pour les enums,
        //    on utilise une colonne string puis on contraindra via le modèle)
        Schema::table('rendez_vouses', function (Blueprint $table) {
            // Remplacer l'enum par une string (plus flexible, contrainte via validation)
            $table->string('statut')->default('Planifié')->change();

            // Durée du RDV
            $table->dateTime('date_heure_fin')->nullable()->after('date_heure');

            // Informations complémentaires
            $table->string('type_consultation')->nullable()->after('motif');
            $table->string('salle')->nullable()->after('type_consultation');
            $table->text('notes')->nullable()->after('salle');

            // Couleur personnalisée (optionnelle — calculée par statut sinon)
            $table->string('couleur')->nullable()->after('notes');
        });
    }

    public function down(): void
    {
        Schema::table('rendez_vouses', function (Blueprint $table) {
            $table->dropColumn(['date_heure_fin', 'type_consultation', 'salle', 'notes', 'couleur']);
        });
    }
};
