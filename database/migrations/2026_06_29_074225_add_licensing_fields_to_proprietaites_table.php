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
            $table->string('license_key')->nullable()->unique();
            $table->enum('license_status', ['active', 'expired', 'suspended'])->default('active');
            $table->date('license_expires_at')->nullable();
            $table->integer('max_users')->default(10);
            $table->integer('max_patients')->default(1000);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('proprietaites', function (Blueprint $table) {
            $table->dropColumn(['license_key', 'license_status', 'license_expires_at', 'max_users', 'max_patients']);
        });
    }
};
