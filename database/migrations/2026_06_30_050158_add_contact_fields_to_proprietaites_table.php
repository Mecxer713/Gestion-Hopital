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
            if (!Schema::hasColumn('proprietaites', 'email')) {
                $table->string('email')->nullable();
            }
            if (!Schema::hasColumn('proprietaites', 'site_web')) {
                $table->string('site_web')->nullable();
            }
            if (!Schema::hasColumn('proprietaites', 'description')) {
                $table->text('description')->nullable();
            }
            if (!Schema::hasColumn('proprietaites', 'ville')) {
                $table->string('ville')->nullable();
            }
            if (!Schema::hasColumn('proprietaites', 'province')) {
                $table->string('province')->nullable();
            }
            if (!Schema::hasColumn('proprietaites', 'pays')) {
                $table->string('pays')->nullable();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('proprietaites', function (Blueprint $table) {
            //
        });
    }
};
