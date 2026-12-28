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
        Schema::create('clients_api', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proprietaite_id')->constrained();
            $table->string('nom');
            $table->string('jeton', 64)->unique(); // empreinte SHA-256 : le jeton lui-même n'est jamais gardé
            $table->json('ressources');
            $table->dateTime('expire_le')->nullable();
            $table->dateTime('revoque_le')->nullable();
            $table->dateTime('utilise_le')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clients_api');
    }
};
