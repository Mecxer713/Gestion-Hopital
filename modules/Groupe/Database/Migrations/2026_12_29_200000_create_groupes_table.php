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
        Schema::create('groupes', function (Blueprint $table) {
            $table->id();
            $table->string('nom')->unique();
            $table->timestamps();
        });
        // Hôpitaux du groupe, puis personnes qui en voient les chiffres.
        Schema::table('proprietaites', fn (Blueprint $table) => $table->foreignId('groupe_id')->nullable()->index()->constrained()->nullOnDelete());
        Schema::table('users', fn (Blueprint $table) => $table->foreignId('groupe_id')->nullable()->index()->constrained()->nullOnDelete());
    }

    public function down(): void
    {
        foreach (['users', 'proprietaites'] as $nom) {
            Schema::table($nom, function (Blueprint $table) {
                $table->dropForeign(['groupe_id']);
                $table->dropIndex(['groupe_id']);
                $table->dropColumn('groupe_id');
            });
        }
        Schema::dropIfExists('groupes');
    }
};
