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
        Schema::create('contrats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proprietaite_id')->constrained('proprietaites')->cascadeOnDelete();
            $table->foreignId('agent_id')->constrained('agents');
            $table->string('type', 30);
            $table->string('fonction');
            $table->date('debut');
            $table->date('fin')->nullable();
            $table->unsignedSmallInteger('jours_conge')->default(0); // par an
            $table->string('note', 500)->nullable();
            $table->timestamps();
            $table->index(['proprietaite_id', 'fin']);
        });

        Schema::create('conges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proprietaite_id')->constrained('proprietaites')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users');
            $table->string('type', 30);
            $table->date('du');
            $table->date('au');
            $table->string('motif', 500)->nullable();
            $table->string('statut', 20)->default('Demandé');
            $table->foreignId('decide_par_id')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('decide_le')->nullable();
            $table->string('reponse', 500)->nullable();
            $table->foreignId('garde_id')->nullable()->constrained('gardes')->nullOnDelete();
            $table->timestamps();
            $table->index(['proprietaite_id', 'statut', 'du']);
            $table->index(['user_id', 'du']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('conges');
        Schema::dropIfExists('contrats');
    }
};
