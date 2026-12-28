<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Nouveau rôle ; sur une base neuve, c'est le seeder qui crée les rôles.
        if (DB::table('roles')->exists()) {
            DB::table('roles')->insertOrIgnore(['name' => 'Pharmacien', 'guard_name' => 'web', 'created_at' => now(), 'updated_at' => now()]);
            app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        }

        // ─── Ordonnances ─────────────────────────────────────────────────────────
        Schema::table('ordonnances', function (Blueprint $table) {
            $table->decimal('poids', 6, 2)->nullable()->change();
            $table->string('alerte_allergie', 500)->nullable(); // alerte vue et confirmée par le prescripteur
        });
        Schema::create('ordonnance_lignes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ordonnance_id')->constrained()->cascadeOnDelete();
            $table->foreignId('produit_id')->nullable()->constrained()->nullOnDelete();
            $table->text('medicament');
            $table->string('dose')->nullable();
            $table->string('frequence')->nullable();
            $table->string('duree')->nullable();
            $table->unsignedInteger('quantite')->nullable(); // vide : ancienne ordonnance, jamais délivrée ici
            $table->unsignedInteger('quantite_delivree')->default(0);
            $table->text('instructions')->nullable();
            $table->timestamps();
        });

        // ─── Stock par lot ───────────────────────────────────────────────────────
        Schema::create('lots_produit', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proprietaite_id')->constrained();
            $table->foreignId('produit_id')->index()->constrained()->cascadeOnDelete();
            $table->foreignId('reception_id')->nullable()->index()->constrained()->nullOnDelete();
            $table->string('numero_lot')->nullable();
            $table->date('date_peremption')->nullable();
            $table->unsignedInteger('quantite');
            $table->timestamps();
        });
        Schema::create('delivrances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proprietaite_id')->constrained();
            $table->foreignId('ordonnance_id')->index()->constrained();
            $table->foreignId('facture_id')->nullable()->index()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->dateTime('annulee_le')->nullable();
            $table->timestamps();
        });
        Schema::create('mouvements_stock', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proprietaite_id')->constrained();
            $table->foreignId('produit_id')->index()->constrained()->cascadeOnDelete();
            $table->foreignId('lot_id')->nullable()->constrained('lots_produit')->nullOnDelete();
            $table->foreignId('ordonnance_ligne_id')->nullable()->constrained('ordonnance_lignes')->nullOnDelete();
            $table->foreignId('delivrance_id')->nullable()->index()->constrained('delivrances')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 20); // Entrée, Délivrance, Retour, Inventaire
            $table->integer('quantite'); // négative pour une sortie
            $table->string('motif')->nullable();
            $table->timestamps();
        });
        Schema::table('receptions', function (Blueprint $table) {
            $table->string('numero_lot')->nullable();
            $table->date('date_peremption')->nullable();
        });

        // ─── Laboratoire ─────────────────────────────────────────────────────────
        Schema::create('modeles_examen', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proprietaite_id')->constrained();
            $table->string('nom');
            $table->string('type_examen');
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('modele_examen_parametres', function (Blueprint $table) {
            $table->id();
            $table->foreignId('modele_examen_id')->constrained('modeles_examen')->cascadeOnDelete();
            $table->string('parametre');
            $table->string('unite')->nullable();
            $table->decimal('valeur_min', 14, 4)->nullable();
            $table->decimal('valeur_max', 14, 4)->nullable();
            $table->string('valeur_reference')->nullable();
            $table->timestamps();
        });
        Schema::table('examen_labos', fn (Blueprint $table) => $table->foreignId('modele_examen_id')->nullable()->constrained('modeles_examen')->nullOnDelete());
        Schema::table('resultat_labos', function (Blueprint $table) {
            $table->decimal('valeur_min', 14, 4)->nullable();
            $table->decimal('valeur_max', 14, 4)->nullable();
            $table->boolean('anormal')->default(false);
        });

        $this->reprendreOrdonnances();
        $this->reprendreStock();
    }

    private function reprendreOrdonnances(): void
    {
        foreach (DB::table('ordonnances')->orderBy('id')->lazyById(500) as $o) {
            foreach (array_filter(array_map('trim', preg_split('/\R/', (string) $o->medicaments))) as $texte) {
                DB::table('ordonnance_lignes')->insert([
                    'ordonnance_id' => $o->id, 'medicament' => $texte, 'created_at' => $o->created_at, 'updated_at' => $o->updated_at,
                ]);
            }
        }
    }

    /** Le stock actuel devient un premier lot, avec la date de péremption connue. */
    private function reprendreStock(): void
    {
        foreach (DB::table('produits')->orderBy('id')->lazyById(500) as $p) {
            if ((int) $p->quantite <= 0) {
                continue;
            }
            $dates = ['created_at' => now(), 'updated_at' => now()];
            $lot = DB::table('lots_produit')->insertGetId([
                'proprietaite_id' => $p->proprietaite_id, 'produit_id' => $p->id, 'numero_lot' => 'Stock initial',
                'date_peremption' => rescue(fn () => $p->date_expiration ? Carbon::parse($p->date_expiration)->toDateString() : null, null, false),
                'quantite' => (int) $p->quantite, ...$dates,
            ]);
            DB::table('mouvements_stock')->insert([
                'proprietaite_id' => $p->proprietaite_id, 'produit_id' => $p->id, 'lot_id' => $lot,
                'type' => 'Entrée', 'quantite' => (int) $p->quantite, 'motif' => 'Reprise du stock existant', ...$dates,
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('resultat_labos', fn (Blueprint $table) => $table->dropColumn(['valeur_min', 'valeur_max', 'anormal']));
        Schema::table('examen_labos', fn (Blueprint $table) => $table->dropConstrainedForeignId('modele_examen_id'));
        Schema::dropIfExists('modele_examen_parametres');
        Schema::dropIfExists('modeles_examen');
        Schema::table('receptions', fn (Blueprint $table) => $table->dropColumn(['numero_lot', 'date_peremption']));
        Schema::dropIfExists('mouvements_stock');
        Schema::dropIfExists('delivrances');
        Schema::dropIfExists('lots_produit');
        Schema::dropIfExists('ordonnance_lignes');
        // `poids` reste facultatif : le rendre obligatoire échouerait sur les ordonnances sans poids.
        Schema::table('ordonnances', fn (Blueprint $table) => $table->dropColumn('alerte_allergie'));
    }
};
