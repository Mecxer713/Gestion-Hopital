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
        Schema::table('demandes_imagerie', function (Blueprint $table) {
            $table->foreignId('prescripteur_id')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('planifie_le')->nullable();
            $table->unsignedSmallInteger('duree')->default(30);
            $table->string('salle', 60)->nullable();
            $table->dateTime('valide_le')->nullable();
            $table->foreignId('valide_par_id')->nullable()->constrained('users')->nullOnDelete();
        });
        DB::table('demandes_imagerie')->whereNotNull('interprete_le')->update(['valide_le' => DB::raw('interprete_le'), 'valide_par_id' => DB::raw('interprete_par_id')]);
    }

    public function down(): void
    {
        Schema::table('demandes_imagerie', function (Blueprint $table) {
            $table->dropConstrainedForeignId('prescripteur_id');
            $table->dropConstrainedForeignId('valide_par_id');
            $table->dropColumn(['planifie_le', 'duree', 'salle', 'valide_le']);
        });
    }
};
