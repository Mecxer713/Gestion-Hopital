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
        Schema::table('examen_labos', function (Blueprint $table) {
            $table->boolean('urgent')->default(false);
            $table->foreignId('prescripteur_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('nature_prelevement', 60)->nullable();
            $table->dateTime('preleve_le')->nullable();
            $table->foreignId('preleve_par_id')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('valide_le')->nullable();
            $table->foreignId('valide_par_id')->nullable()->constrained('users')->nullOnDelete();
        });
        // Un examen terminé avant cette version a déjà été rendu au patient.
        DB::table('examen_labos')->where('statut', 'Terminé')->update(['valide_le' => DB::raw('updated_at')]);
    }

    public function down(): void
    {
        Schema::table('examen_labos', function (Blueprint $table) {
            foreach (['prescripteur_id', 'preleve_par_id', 'valide_par_id'] as $colonne) {
                $table->dropConstrainedForeignId($colonne);
            }
            $table->dropColumn(['urgent', 'nature_prelevement', 'preleve_le', 'valide_le']);
        });
    }
};
