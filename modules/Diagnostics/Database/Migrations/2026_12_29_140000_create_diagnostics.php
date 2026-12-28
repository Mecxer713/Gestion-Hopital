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
        Schema::create('codes_diagnostic', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proprietaite_id')->constrained();
            $table->string('code', 10);
            $table->string('libelle');
            $table->boolean('a_declarer')->default(false);
            $table->boolean('actif')->default(true);
            $table->timestamps();
            $table->unique(['proprietaite_id', 'code']);
        });

        Schema::create('diagnostics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proprietaite_id')->constrained();
            $table->foreignId('patient_id')->constrained();
            $table->foreignId('code_diagnostic_id')->constrained('codes_diagnostic')->restrictOnDelete();
            $table->date('date');
            $table->string('type', 20)->default('Principal');
            $table->string('certitude', 20)->default('Suspecté');
            $table->text('note')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['proprietaite_id', 'date']);
            $table->index('patient_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('diagnostics');
        Schema::dropIfExists('codes_diagnostic');
    }
};
