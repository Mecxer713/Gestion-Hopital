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
        Schema::create('acces_urgence', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proprietaite_id')->constrained('proprietaites')->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('motif', 500);
            $table->string('ip', 45)->nullable();
            $table->dateTime('expire_le');
            $table->timestamps();
            $table->index(['user_id', 'patient_id', 'expire_le']);
        });
        // Rôle au moment de l'accès : il peut changer ensuite.
        Schema::table('acces_dossiers', fn (Blueprint $table) => $table->string('role')->nullable());
    }

    public function down(): void
    {
        Schema::dropIfExists('acces_urgence');
        Schema::table('acces_dossiers', fn (Blueprint $table) => $table->dropColumn('role'));
    }
};
