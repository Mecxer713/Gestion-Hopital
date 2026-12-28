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
        Schema::table('proprietaites', function (Blueprint $table) {
            // Informations générales supplémentaires
            $table->string('slogan')->nullable()->after('nom_firme');
            $table->string('telephone2')->nullable()->after('telephone');
            $table->string('code_postal')->nullable();

            // Nouvelles colonnes JSON
            $table->json('legal_settings')->nullable()->after('document_settings');
            $table->json('bank_settings')->nullable()->after('legal_settings');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('proprietaites', function (Blueprint $table) {
            $table->dropColumn(['slogan', 'telephone2', 'code_postal', 'legal_settings', 'bank_settings']);
        });
    }
};
