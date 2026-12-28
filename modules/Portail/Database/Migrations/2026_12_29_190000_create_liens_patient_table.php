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
        Schema::create('liens_patient', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proprietaite_id')->constrained();
            $table->foreignId('patient_id')->constrained();
            $table->string('jeton', 64)->unique(); // empreinte : le lien lui-même n'est jamais gardé
            $table->string('type', 30);
            $table->unsignedBigInteger('document_id');
            $table->string('titre');
            $table->dateTime('expire_le');
            $table->dateTime('revoque_le')->nullable();
            $table->dateTime('ouvert_le')->nullable();
            $table->unsignedTinyInteger('essais')->default(0);
            $table->string('envoi', 20)->default('À remettre'); // SMS, À remettre
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->index('patient_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('liens_patient');
    }
};
