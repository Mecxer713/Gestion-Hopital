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
        Schema::table('chambres', fn (Blueprint $table) => $table->foreignId('service_id')->nullable()->constrained('services')->nullOnDelete());
    }

    public function down(): void
    {
        Schema::table('chambres', fn (Blueprint $table) => $table->dropConstrainedForeignId('service_id'));
    }
};
