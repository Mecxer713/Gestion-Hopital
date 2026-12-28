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
    public function up(): void
    {
        Schema::table('patients', function (Blueprint $table) {
            $table->string('ins', 40)->nullable();
            $table->date('ins_verifie_le')->nullable();
        });
        // Unique parmi les dossiers actifs : un dossier archivé ne bloque pas l'identifiant.
        DB::statement('create unique index patients_ins_unique on patients (proprietaite_id, ins) where deleted_at is null');
    }

    public function down(): void
    {
        DB::statement('drop index patients_ins_unique');
        Schema::table('patients', fn (Blueprint $table) => $table->dropColumn(['ins', 'ins_verifie_le']));
    }
};
