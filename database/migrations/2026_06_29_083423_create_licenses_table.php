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
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('licenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proprietaite_id')->nullable()->constrained()->onDelete('cascade');
            $table->string('key')->unique();
            $table->enum('status', ['active', 'expired', 'suspended', 'revoked'])->default('active');
            $table->date('expires_at')->nullable();
            $table->integer('max_users')->default(10);
            $table->integer('max_patients')->default(1000);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('licenses');
    }
};
