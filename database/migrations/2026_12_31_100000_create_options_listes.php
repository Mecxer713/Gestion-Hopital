<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Colonnes trop courtes pour une option écrite par un hôpital : elles passent à 60 lettres. */
    private const COLONNES = [
        'visites' => ['type', 'mode_arrivee', 'issue'], 'diagnostics' => ['type'], 'interventions' => ['type', 'anesthesie'], 'intervention_user' => ['fonction'],
        'demandes_imagerie' => ['modalite'], 'consentements' => ['mode'], 'soins_planifies' => ['type'], 'equipements' => ['categorie', 'statut'],
        'entreprises' => ['type'], 'hebergements' => ['issue'], 'produits' => ['nature'], 'accouchements' => ['mode', 'etat_mere'], 'suivis_grossesse' => ['albuminurie'],
        'contrats' => ['type'], 'conges' => ['type'], 'passages' => ['orientation'], 'tarifs' => ['categorie'], 'facture_lignes' => ['categorie'],
        'actes_a_facturer' => ['categorie'], 'gardes' => ['type'], 'services' => ['type'],
    ];

    public function up(): void
    {
        Schema::create('options_listes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proprietaite_id')->constrained('proprietaites')->cascadeOnDelete();
            $table->string('liste', 60);
            $table->string('valeur', 60);
            $table->boolean('ajoutee')->default(false); // faux : option livrée avec le logiciel, masquée ou déplacée
            $table->boolean('actif')->default(true);
            $table->unsignedInteger('ordre')->nullable();
            $table->timestamps();
            $table->unique(['proprietaite_id', 'liste', 'valeur']);
        });

        // SQLite, utilisé seulement pour les tests, ne limite pas la longueur d'un texte.
        if (DB::getDriverName() === 'pgsql') {
            foreach (self::COLONNES as $table => $colonnes) {
                foreach ($colonnes as $colonne) {
                    DB::statement("alter table {$table} alter column {$colonne} type varchar(60)");
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('options_listes');
    }
};
