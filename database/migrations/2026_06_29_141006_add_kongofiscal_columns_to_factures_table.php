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
        Schema::table('factures', function (Blueprint $table) {
            $table->string('kongo_isf')->nullable();
            $table->text('kongo_qr_code')->nullable();
            $table->string('kongo_code_dgi')->nullable();
            $table->string('kongo_nid')->nullable();
            $table->string('kongo_compteurs')->nullable();
            $table->string('kongo_heure')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('factures', function (Blueprint $table) {
            $table->dropColumn([
                'kongo_isf',
                'kongo_qr_code',
                'kongo_code_dgi',
                'kongo_nid',
                'kongo_compteurs',
                'kongo_heure'
            ]);
        });
    }
};
