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
        Schema::create('tarifs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proprietaite_id')->constrained();
            $table->string('libelle');
            $table->string('categorie', 40);
            $table->decimal('prix', 12, 2);
            $table->string('devise', 10);
            $table->boolean('actif')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        // Conventions avec les entreprises.
        Schema::table('entreprises', function (Blueprint $table) {
            $table->string('email')->nullable();
            $table->decimal('taux_prise_en_charge', 5, 2)->default(0);
            $table->boolean('actif')->default(true);
            $table->softDeletes();
        });
        Schema::table('patients', fn (Blueprint $table) => $table->foreignId('entreprise_id')->nullable()->index()->constrained()->nullOnDelete());

        Schema::create('releves_entreprise', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proprietaite_id')->constrained();
            $table->foreignId('entreprise_id')->constrained();
            $table->string('num_releve', 30);
            $table->date('periode'); // premier jour du mois
            $table->string('devise', 10);
            $table->decimal('montant', 14, 2);
            $table->string('statut', 20)->default('Émis'); // Émis, Payé
            $table->date('regle_le')->nullable();
            $table->timestamps();
            $table->unique(['proprietaite_id', 'num_releve']);
        });

        Schema::table('factures', function (Blueprint $table) {
            $table->decimal('montant_total', 12, 2)->change();
            $table->decimal('montant_paye', 12, 2)->default(0);
            $table->foreignId('entreprise_id')->nullable()->index()->constrained()->nullOnDelete();
            $table->decimal('taux_prise_en_charge', 5, 2)->default(0);
            $table->decimal('part_entreprise', 12, 2)->default(0);
            $table->foreignId('releve_entreprise_id')->nullable()->index()->constrained('releves_entreprise')->nullOnDelete();
            $table->foreignId('hebergement_id')->nullable()->index()->constrained()->nullOnDelete();
        });

        Schema::create('facture_lignes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('facture_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tarif_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('produit_id')->nullable()->constrained()->nullOnDelete();
            $table->string('categorie', 40);
            $table->string('libelle');
            $table->decimal('quantite', 10, 2);
            $table->decimal('prix_unitaire', 12, 2);
            $table->decimal('total', 12, 2);
            $table->timestamps();
        });

        Schema::create('sessions_caisse', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proprietaite_id')->constrained();
            $table->foreignId('user_id')->constrained();
            $table->dateTime('ouverte_le');
            $table->dateTime('fermee_le')->nullable();
            // Montants par devise : {"USD": 20, "CDF": 5000}
            $table->json('fonds');
            $table->json('attendu')->nullable();
            $table->json('compte')->nullable();
            $table->json('ecart')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();
            $table->index(['proprietaite_id', 'user_id', 'fermee_le']);
        });

        Schema::create('paiements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proprietaite_id')->constrained();
            $table->foreignId('facture_id')->nullable()->index()->constrained();
            $table->foreignId('releve_entreprise_id')->nullable()->index()->constrained('releves_entreprise');
            $table->foreignId('session_caisse_id')->nullable()->index()->constrained('sessions_caisse');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('num_recu', 30)->nullable();
            $table->decimal('montant', 14, 2);
            $table->string('devise', 10);
            $table->string('mode', 20); // Espèces, GoPay, Virement, Reprise
            $table->string('reference')->nullable()->unique(); // un paiement en ligne n'est compté qu'une fois
            $table->dateTime('recu_le')->index();
            $table->dateTime('annule_le')->nullable();
            $table->foreignId('annule_par_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('motif_annulation')->nullable();
            $table->timestamps();
            $table->unique(['proprietaite_id', 'num_recu']);
        });

        Schema::create('transactions_gopay', function (Blueprint $table) {
            $table->id();
            $table->foreignId('facture_id')->constrained()->cascadeOnDelete();
            $table->string('reference')->unique();
            $table->string('trans_id')->nullable();
            $table->decimal('montant', 12, 2);
            $table->string('devise', 10);
            $table->dateTime('confirmee_le')->nullable();
            $table->timestamps();
        });

        // Séjours : une ligne par chambre occupée, pour facturer juste après un transfert.
        Schema::table('chambres', fn (Blueprint $table) => $table->decimal('prix_journalier', 12, 2)->nullable());
        Schema::create('sejour_chambres', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hebergement_id')->constrained()->cascadeOnDelete();
            $table->foreignId('chambre_id')->nullable()->constrained()->nullOnDelete();
            $table->string('numero');
            $table->decimal('prix_journalier', 12, 2)->nullable();
            $table->date('du');
            $table->date('au')->nullable();
            $table->timestamps();
        });

        $this->reprendreFactures();
        $this->reprendreEntreprises();
        $this->reprendreSejours();
    }

    /** Chaque ancienne facture reçoit sa ligne et, si elle était payée, son paiement. */
    private function reprendreFactures(): void
    {
        $devises = DB::table('proprietaites')->pluck('financial_settings', 'id')
            ->map(fn ($json) => json_decode((string) $json, true)['default_currency'] ?? 'USD');
        $categories = ['Consultation' => 'Consultation', 'Hospitalisation' => 'Hospitalisation', 'Laboratoire / Examens' => 'Laboratoire', 'Pharmacie' => 'Pharmacie'];

        foreach (DB::table('factures')->orderBy('id')->lazyById(500) as $f) {
            $dates = ['created_at' => $f->created_at, 'updated_at' => $f->updated_at];
            $devise = $f->devise ?: $devises[$f->proprietaite_id];

            DB::table('facture_lignes')->insert([
                'facture_id' => $f->id, 'categorie' => $categories[$f->motif] ?? 'Autre', 'libelle' => $f->motif,
                'quantite' => 1, 'prix_unitaire' => $f->montant_total, 'total' => $f->montant_total, ...$dates,
            ]);

            if ($f->statut === 'Payée') {
                DB::table('paiements')->insert([
                    'proprietaite_id' => $f->proprietaite_id, 'facture_id' => $f->id, 'montant' => $f->montant_total,
                    'devise' => $devise, 'mode' => 'Reprise', 'recu_le' => $f->created_at ?? $f->date_facture, ...$dates,
                ]);
            } elseif ($f->statut === 'En attente' && $f->transaction_reference) {
                DB::table('transactions_gopay')->insertOrIgnore([
                    'facture_id' => $f->id, 'reference' => $f->transaction_reference, 'trans_id' => $f->gopay_trans_id,
                    'montant' => $f->montant_total, 'devise' => $devise, ...$dates,
                ]);
            }

            DB::table('factures')->where('id', $f->id)->update([
                'devise' => $devise,
                'montant_paye' => $f->statut === 'Payée' ? $f->montant_total : 0,
            ]);
        }
    }

    /** Le nom d'entreprise saisi en texte devient une vraie fiche, avec un taux à renseigner. */
    private function reprendreEntreprises(): void
    {
        $fiches = [];
        foreach (DB::table('entreprises')->get() as $e) {
            $fiches[$e->proprietaite_id . '|' . mb_strtolower(trim($e->nom_entrep))] = $e->id;
        }

        foreach (DB::table('patients')->whereNotNull('entreprise')->where('entreprise', '!=', '')->orderBy('id')->lazyById(500) as $p) {
            $nom = trim($p->entreprise);
            if ($nom === '') {
                continue;
            }
            $cle = $p->proprietaite_id . '|' . mb_strtolower($nom);
            $fiches[$cle] ??= DB::table('entreprises')->insertGetId([
                'proprietaite_id' => $p->proprietaite_id, 'nom_entrep' => $nom, 'telephone' => '', 'adresse' => '',
                'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('patients')->where('id', $p->id)->update(['entreprise_id' => $fiches[$cle]]);
        }
    }

    private function reprendreSejours(): void
    {
        foreach (DB::table('hebergements')->orderBy('id')->lazyById(500) as $h) {
            DB::table('sejour_chambres')->insert([
                'hebergement_id' => $h->id, 'chambre_id' => $h->chambre_id, 'numero' => $h->numero,
                'du' => $h->dateCreation, 'au' => $h->dateSortie, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('sejour_chambres');
        Schema::table('chambres', fn (Blueprint $table) => $table->dropColumn('prix_journalier'));
        Schema::dropIfExists('transactions_gopay');
        Schema::dropIfExists('paiements');
        Schema::dropIfExists('sessions_caisse');
        Schema::dropIfExists('facture_lignes');
        Schema::table('factures', function (Blueprint $table) {
            foreach (['entreprise_id', 'releve_entreprise_id', 'hebergement_id'] as $colonne) {
                $table->dropForeign([$colonne]);
                $table->dropIndex([$colonne]);
            }
            $table->dropColumn(['montant_paye', 'entreprise_id', 'taux_prise_en_charge', 'part_entreprise', 'releve_entreprise_id', 'hebergement_id']);
        });
        Schema::dropIfExists('releves_entreprise');
        Schema::table('patients', function (Blueprint $table) {
            $table->dropForeign(['entreprise_id']);
            $table->dropIndex(['entreprise_id']);
            $table->dropColumn('entreprise_id');
        });
        Schema::table('entreprises', fn (Blueprint $table) => $table->dropColumn(['email', 'taux_prise_en_charge', 'actif', 'deleted_at']));
        Schema::dropIfExists('tarifs');
    }
};
