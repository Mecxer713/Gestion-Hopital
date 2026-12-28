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
        foreach (['consultations', 'fiches', 'ordonnances'] as $nom) {
            Schema::table($nom, function (Blueprint $table) use ($nom) {
                $table->dateTime('valide_le')->nullable();
                $table->foreignId('valide_par_id')->nullable()->constrained('users')->nullOnDelete();
                if ($nom !== 'fiches') {
                    // Le médecin qui a prescrit : il est prévenu des résultats et ne délivre pas lui-même.
                    $table->foreignId('prescripteur_id')->nullable()->constrained('users')->nullOnDelete();
                }
            });
        }
        // Les ordonnances déjà écrites étaient transmises telles quelles à la pharmacie.
        DB::table('ordonnances')->update(['valide_le' => DB::raw('created_at')]);
    }

    public function down(): void
    {
        foreach (['consultations', 'fiches', 'ordonnances'] as $nom) {
            Schema::table($nom, function (Blueprint $table) use ($nom) {
                $table->dropConstrainedForeignId('valide_par_id');
                if ($nom !== 'fiches') {
                    $table->dropConstrainedForeignId('prescripteur_id');
                }
                $table->dropColumn('valide_le');
            });
        }
    }
};
