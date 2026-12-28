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
            $table->json('financial_settings')->nullable();
            $table->json('fiscal_settings')->nullable();
            $table->json('document_settings')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('proprietaites', function (Blueprint $table) {
            $table->dropColumn([
                'financial_settings',
                'fiscal_settings',
                'document_settings'
            ]);
        });
    }
};
