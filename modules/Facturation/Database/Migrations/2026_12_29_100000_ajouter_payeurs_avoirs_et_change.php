<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Payeurs : entreprise, assurance, mutuelle, caisse publique ou programme de gratuité.
        Schema::table('entreprises', fn (Blueprint $table) => $table->string('type', 30)->default('Entreprise'));

        Schema::create('couvertures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proprietaite_id')->constrained();
            $table->foreignId('patient_id')->index()->constrained()->cascadeOnDelete();
            $table->foreignId('entreprise_id')->index()->constrained()->cascadeOnDelete();
            $table->string('num_affilie', 60)->nullable();
            $table->decimal('taux', 5, 2)->nullable(); // vide : taux de la convention
            $table->unsignedSmallInteger('ordre')->default(1);
            $table->date('debut')->nullable();
            $table->date('fin')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('facture_payeurs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('facture_id')->index()->constrained()->cascadeOnDelete();
            $table->foreignId('entreprise_id')->index()->constrained();
            $table->string('num_affilie', 60)->nullable();
            $table->decimal('taux', 5, 2)->nullable(); // vide : programme qui paie des prestations entières
            $table->decimal('montant', 12, 2);
            $table->foreignId('releve_entreprise_id')->nullable()->index()->constrained('releves_entreprise')->nullOnDelete();
            $table->timestamps();
        });
        DB::statement('insert into facture_payeurs (facture_id, entreprise_id, taux, montant, releve_entreprise_id, created_at, updated_at)
            select id, entreprise_id, taux_prise_en_charge, part_entreprise, releve_entreprise_id, created_at, updated_at
            from factures where entreprise_id is not null and part_entreprise > 0');

        Schema::table('factures', function (Blueprint $table) {
            $table->dropIndex(['releve_entreprise_id']);
            $table->dropIndex(['entreprise_id']);
            $table->dropConstrainedForeignId('releve_entreprise_id');
            $table->dropConstrainedForeignId('entreprise_id');
            $table->dropColumn('taux_prise_en_charge');
        });

        // Avoirs et nouvelle tentative de déclaration.
        Schema::table('factures', function (Blueprint $table) {
            $table->string('type_piece', 10)->default('Facture'); // Facture, Avoir
            $table->foreignId('avoir_de_id')->nullable()->unique()->constrained('factures');
            $table->string('motif_avoir')->nullable();
            $table->dateTime('declaration_echec_le')->nullable()->index();
            $table->unsignedSmallInteger('declaration_essais')->default(0);
        });

        // Groupe de taxe par prestation. Le taux est gardé sur la ligne : une réimpression ne change pas.
        Schema::table('tarifs', function (Blueprint $table) {
            $table->string('groupe_taxe', 2)->nullable();
            $table->foreignId('programme_id')->nullable()->constrained('entreprises')->nullOnDelete();
        });
        Schema::table('facture_lignes', function (Blueprint $table) {
            $table->string('groupe_taxe', 2)->nullable();
            $table->decimal('taux_taxe', 5, 2)->nullable();
        });

        // Caisse en plusieurs devises : ce qui est réellement reçu, et le taux du jour.
        Schema::create('taux_change', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proprietaite_id')->constrained();
            $table->string('de', 10);
            $table->string('vers', 10);
            $table->decimal('taux', 14, 4); // 1 « de » = taux « vers »
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->index(['proprietaite_id', 'de', 'vers']);
        });
        Schema::table('paiements', function (Blueprint $table) {
            $table->decimal('montant_recu', 14, 2)->nullable();
            $table->string('devise_recue', 10)->nullable();
            $table->decimal('taux_change', 14, 4)->nullable();
        });
        DB::table('paiements')->update(['montant_recu' => DB::raw('montant'), 'devise_recue' => DB::raw('devise')]);
    }

    public function down(): void
    {
        Schema::table('paiements', fn (Blueprint $table) => $table->dropColumn(['montant_recu', 'devise_recue', 'taux_change']));
        Schema::dropIfExists('taux_change');
        Schema::table('facture_lignes', fn (Blueprint $table) => $table->dropColumn(['groupe_taxe', 'taux_taxe']));
        Schema::table('tarifs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('programme_id');
            $table->dropColumn('groupe_taxe');
        });
        Schema::table('factures', function (Blueprint $table) {
            $table->dropForeign(['avoir_de_id']);
            $table->dropUnique(['avoir_de_id']);
            $table->dropIndex(['declaration_echec_le']);
            $table->dropColumn(['type_piece', 'avoir_de_id', 'motif_avoir', 'declaration_echec_le', 'declaration_essais']);
        });
        Schema::table('factures', function (Blueprint $table) {
            $table->foreignId('entreprise_id')->nullable()->index()->constrained()->nullOnDelete();
            $table->decimal('taux_prise_en_charge', 5, 2)->default(0);
            $table->foreignId('releve_entreprise_id')->nullable()->index()->constrained('releves_entreprise')->nullOnDelete();
        });
        // L'ancien modèle ne connaît qu'un payeur : le premier est repris.
        foreach (DB::table('facture_payeurs')->orderByDesc('id')->get() as $payeur) {
            DB::table('factures')->where('id', $payeur->facture_id)->update([
                'entreprise_id' => $payeur->entreprise_id,
                'taux_prise_en_charge' => $payeur->taux ?? 100,
                'releve_entreprise_id' => $payeur->releve_entreprise_id,
            ]);
        }
        Schema::dropIfExists('facture_payeurs');
        Schema::dropIfExists('couvertures');
        Schema::table('entreprises', fn (Blueprint $table) => $table->dropColumn('type'));
    }
};
