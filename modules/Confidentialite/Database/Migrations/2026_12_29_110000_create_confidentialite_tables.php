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
        Schema::create('acces_dossiers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proprietaite_id')->constrained();
            $table->foreignId('patient_id')->constrained();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('acteur'); // nom gardé même si le compte est supprimé
            $table->string('action', 20);
            $table->string('objet', 60);
            $table->string('ip', 45)->nullable();
            $table->dateTime('le')->index();
            $table->index(['patient_id', 'le']);
        });

        Schema::create('consentements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proprietaite_id')->constrained();
            $table->foreignId('patient_id')->index()->constrained();
            $table->string('objet', 20);
            $table->boolean('accorde');
            $table->string('mode', 20);
            $table->string('note')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('consentements');
        Schema::dropIfExists('acces_dossiers');
    }
};
