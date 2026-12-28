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
        Schema::table('produits', fn (Blueprint $table) => $table->string('nature', 20)->default('Médicament')->index());
    }

    public function down(): void
    {
        Schema::table('produits', fn (Blueprint $table) => $table->dropIndex(['nature']));
        Schema::table('produits', fn (Blueprint $table) => $table->dropColumn('nature'));
    }
};
