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
        Schema::create('gardes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proprietaite_id')->constrained();
            $table->foreignId('user_id')->constrained();
            $table->string('type', 20); // Service, Garde, Absence
            $table->dateTime('debut');
            $table->dateTime('fin');
            $table->string('note')->nullable();
            $table->timestamps();
            $table->index(['proprietaite_id', 'debut']);
            $table->index(['user_id', 'debut']);
        });

        Schema::table('rendez_vouses', fn (Blueprint $table) => $table->dateTime('rappel_sms_le')->nullable());
    }

    public function down(): void
    {
        Schema::table('rendez_vouses', fn (Blueprint $table) => $table->dropColumn('rappel_sms_le'));
        Schema::dropIfExists('gardes');
    }
};
