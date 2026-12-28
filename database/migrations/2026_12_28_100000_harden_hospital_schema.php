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
    /** Numéros métier : uniques par hôpital, et non plus sur toute la plateforme. */
    private const TENANT_UNIQUES = [
        'fiches'       => 'numF',
        'ordonnances'  => 'num_ordonnance',
        'factures'     => 'num_facture',
        'produits'     => 'id_prod',
        'examen_labos' => 'num_examen',
    ];

    public function up(): void
    {
        // PostgreSQL : l'ancien enum laisse une contrainte CHECK qui refuse les
        // statuts « Confirmé », « En cours » et « Absent » de l'agenda.
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE rendez_vouses DROP CONSTRAINT IF EXISTS rendez_vouses_statut_check');
        }

        // Les e-mails de connexion sont désormais enregistrés en minuscules.
        DB::table('users')->update(['email' => DB::raw('lower(email)')]);

        // Laboratoire : rattachement à l'hôpital + suppression logique.
        Schema::table('examen_labos', function (Blueprint $table) {
            $table->foreignId('proprietaite_id')->nullable()->constrained();
            $table->softDeletes();
        });
        DB::table('examen_labos')->update([
            'proprietaite_id' => DB::raw('(select patients.proprietaite_id from patients where patients.id = examen_labos.patient_id)'),
        ]);

        // Hospitalisation : lien réel avec la chambre et date de sortie.
        Schema::table('hebergements', function (Blueprint $table) {
            $table->foreignId('chambre_id')->nullable()->constrained()->nullOnDelete();
            $table->date('dateSortie')->nullable();
            $table->text('motif')->change();
        });
        DB::table('hebergements')->orderBy('id')->each(function ($h) {
            $ids = DB::table('chambres')
                ->where('proprietaite_id', $h->proprietaite_id)
                ->where('numero', $h->numero)
                ->whereNull('deleted_at')
                ->pluck('id');

            if ($ids->count() === 1) {
                DB::table('hebergements')->where('id', $h->id)->update(['chambre_id' => $ids->first()]);
            }
        });

        foreach (self::TENANT_UNIQUES as $table => $column) {
            Schema::table($table, function (Blueprint $blueprint) use ($column) {
                $blueprint->dropUnique([$column]);
                $blueprint->unique(['proprietaite_id', $column]);
            });
        }

        // Textes médicaux : 255 caractères ne suffisent pas.
        Schema::table('consultations', fn (Blueprint $table) => $table->text('observation')->change());
        Schema::table('ordonnances', function (Blueprint $table) {
            $table->text('medicaments')->change();
            $table->decimal('poids', 6, 2)->change(); // dosage des nourrissons
        });

        // Les prix d'achat ont des décimales (saisies au centime dans le formulaire).
        Schema::table('commandes', fn (Blueprint $table) => $table->decimal('prix_unit', 12, 2)->change());

        // Lien agent -> compte utilisateur, pour couper l'accès au départ de l'agent.
        Schema::table('agents', fn (Blueprint $table) => $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete());

        // Adresse e-mail du patient, nécessaire aux rappels de rendez-vous.
        Schema::table('patients', fn (Blueprint $table) => $table->string('email')->nullable());

        Schema::table('proprietaites', function (Blueprint $table) {
            $table->string('adresse')->nullable()->change();
            $table->string('telephone')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('patients', fn (Blueprint $table) => $table->dropColumn('email'));
        Schema::table('agents', fn (Blueprint $table) => $table->dropConstrainedForeignId('user_id'));

        // Échoue volontairement si deux hôpitaux partagent déjà un même numéro.
        foreach (self::TENANT_UNIQUES as $table => $column) {
            Schema::table($table, function (Blueprint $blueprint) use ($column) {
                $blueprint->unique($column);
                $blueprint->index('proprietaite_id'); // requis par la clé étrangère sous MySQL
                $blueprint->dropUnique(['proprietaite_id', $column]);
            });
        }

        Schema::table('hebergements', function (Blueprint $table) {
            $table->dropConstrainedForeignId('chambre_id');
            $table->dropColumn('dateSortie');
        });

        Schema::table('examen_labos', function (Blueprint $table) {
            $table->dropForeign(['proprietaite_id']);
            $table->dropIndex(['proprietaite_id']);
            $table->dropColumn(['proprietaite_id', 'deleted_at']);
        });
    }
};
