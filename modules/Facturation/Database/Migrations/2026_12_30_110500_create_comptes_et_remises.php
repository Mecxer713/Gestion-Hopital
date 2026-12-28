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
        Schema::create('comptes_patient', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proprietaite_id')->constrained('proprietaites')->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained('patients');
            $table->string('numero', 40);
            $table->string('type', 20); // Visite, Séjour
            $table->morphs('source');
            $table->dateTime('ouvert_le');
            $table->dateTime('ferme_le')->nullable();
            $table->timestamps();
            $table->unique(['proprietaite_id', 'numero']);
            $table->index(['patient_id', 'ferme_le']);
        });

        Schema::create('actes_a_facturer', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proprietaite_id')->constrained('proprietaites')->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained('patients');
            $table->foreignId('compte_id')->nullable()->constrained('comptes_patient')->nullOnDelete();
            $table->foreignId('tarif_id')->nullable()->constrained('tarifs')->nullOnDelete();
            $table->foreignId('facture_id')->nullable()->constrained('factures')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->nullableMorphs('source');
            $table->string('cle', 60)->default(''); // une pièce peut donner plusieurs lignes
            $table->string('categorie', 40);
            $table->string('libelle');
            $table->decimal('quantite', 10, 2)->default(1);
            $table->decimal('prix', 12, 2)->nullable(); // vide : aucun tarif trouvé
            $table->string('devise', 3)->nullable();
            $table->string('statut', 20)->default('À facturer');
            $table->string('motif')->nullable();
            $table->dateTime('realise_le');
            $table->timestamps();
            $table->unique(['source_type', 'source_id', 'cle']);
            $table->index(['proprietaite_id', 'statut']);
            $table->index(['patient_id', 'statut']);
        });

        Schema::table('tarifs', fn (Blueprint $table) => $table->string('declencheur', 80)->nullable()->index());
        Schema::table('factures', function (Blueprint $table) {
            $table->decimal('remise_taux', 5, 2)->default(0);
            $table->string('remise_motif')->nullable();
            $table->foreignId('remise_par_id')->nullable()->constrained('users')->nullOnDelete();
        });
        // Prix avant remise.
        Schema::table('facture_lignes', fn (Blueprint $table) => $table->decimal('prix_brut', 12, 2)->nullable());
    }

    public function down(): void
    {
        Schema::table('facture_lignes', fn (Blueprint $table) => $table->dropColumn('prix_brut'));
        Schema::table('factures', function (Blueprint $table) {
            $table->dropConstrainedForeignId('remise_par_id');
            $table->dropColumn(['remise_taux', 'remise_motif']);
        });
        Schema::table('tarifs', function (Blueprint $table) {
            $table->dropIndex(['declencheur']);
            $table->dropColumn('declencheur');
        });
        Schema::dropIfExists('actes_a_facturer');
        Schema::dropIfExists('comptes_patient');
    }
};
