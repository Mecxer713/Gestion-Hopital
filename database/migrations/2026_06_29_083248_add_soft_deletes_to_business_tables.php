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
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $tables = [
            'fiches', 'patients', 'consultations', 'ordonnances', 'plannings',
            'commandes', 'produits', 'receptions', 'chambres', 'fournisseurs',
            'hebergements', 'factures', 'rendez_vouses', 'agents', 'corp_medicals'
        ];

        foreach ($tables as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->softDeletes();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $tables = [
            'fiches', 'patients', 'consultations', 'ordonnances', 'plannings',
            'commandes', 'produits', 'receptions', 'chambres', 'fournisseurs',
            'hebergements', 'factures', 'rendez_vouses', 'agents', 'corp_medicals'
        ];

        foreach ($tables as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropSoftDeletes();
            });
        }
    }
};
