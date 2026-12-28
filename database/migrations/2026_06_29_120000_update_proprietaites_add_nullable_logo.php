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
        Schema::table('proprietaites', function (Blueprint $table) {
            // Rendre le logo nullable (pas obligatoire à la création)
            $table->string('logo')->nullable()->change();
            // Informations complémentaires
            $table->string('email')->nullable()->after('telephone');
            $table->string('site_web')->nullable()->after('email');
            $table->text('description')->nullable()->after('site_web');
        });
    }

    public function down(): void
    {
        Schema::table('proprietaites', function (Blueprint $table) {
            $table->string('logo')->nullable(false)->change();
            $table->dropColumn(['email', 'site_web', 'description']);
        });
    }
};
