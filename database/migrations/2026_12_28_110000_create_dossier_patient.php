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
    private const DOCUMENTS = ['factures' => 'nom_patient', 'ordonnances' => 'nom_malade'];

    public function up(): void
    {
        // Numérotation continue par hôpital (dossiers, factures, reçus...).
        Schema::create('compteurs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proprietaite_id')->constrained()->cascadeOnDelete();
            $table->string('cle', 40);
            $table->unsignedBigInteger('valeur')->default(0);
            $table->unique(['proprietaite_id', 'cle']);
        });

        Schema::table('patients', function (Blueprint $table) {
            $table->string('num_dossier', 30)->nullable();
            $table->date('date_naissance')->nullable();
            $table->boolean('date_naissance_estimee')->default(false);
            $table->string('sexe', 1)->nullable();
            $table->string('groupe_sanguin', 3)->nullable();
            $table->text('allergies')->nullable();
            $table->text('antecedents')->nullable();
            $table->string('contact_urgence_nom')->nullable();
            $table->string('contact_urgence_tel')->nullable();
            $table->foreignId('fusionne_vers_id')->nullable()->constrained('patients')->nullOnDelete();
            $table->unique(['proprietaite_id', 'num_dossier']);
        });

        foreach (['factures', 'ordonnances', 'hebergements'] as $nom) {
            Schema::table($nom, fn (Blueprint $table) => $table->foreignId('patient_id')->nullable()->index()->constrained()->nullOnDelete());
        }

        $this->reprendrePatients();
        $this->relierSejours();
        $this->relierDocuments();
    }

    private function reprendrePatients(): void
    {
        $compteurs = [];

        foreach (DB::table('patients')->orderBy('id')->lazyById(500) as $p) {
            $numero = $compteurs[$p->proprietaite_id] = ($compteurs[$p->proprietaite_id] ?? 0) + 1;
            $age = is_numeric($p->age_pat) ? min(150, max(0, (int) $p->age_pat)) : null;

            DB::table('patients')->where('id', $p->id)->update([
                'num_dossier' => 'P-' . str_pad((string) $numero, 6, '0', STR_PAD_LEFT),
                // L'âge a été saisi le jour de la création du dossier.
                'date_naissance' => $age === null ? null : Carbon::parse($p->created_at ?? now())->subYears($age)->toDateString(),
                'date_naissance_estimee' => $age !== null,
            ]);
        }

        foreach ($compteurs as $hopital => $valeur) {
            DB::table('compteurs')->insert(['proprietaite_id' => $hopital, 'cle' => 'patient', 'valeur' => $valeur]);
        }
    }

    private function relierSejours(): void
    {
        foreach (DB::table('hebergements')->orderBy('id')->lazyById(500) as $h) {
            $patient = DB::table('fiches')
                ->join('patients', 'patients.id', '=', 'fiches.numP')
                ->where('fiches.numF', $h->numF)
                ->where('fiches.proprietaite_id', $h->proprietaite_id)
                ->where('patients.proprietaite_id', $h->proprietaite_id)
                ->value('patients.id');

            if ($patient) {
                DB::table('hebergements')->where('id', $h->id)->update(['patient_id' => $patient]);
            }
        }
    }

    /** Relie un document seulement si un seul patient de l'hôpital porte ce nom. */
    private function relierDocuments(): void
    {
        foreach (DB::table('proprietaites')->pluck('id') as $hopital) {
            $parNom = [];
            foreach (DB::table('patients')->where('proprietaite_id', $hopital)->whereNull('deleted_at')->select('id', 'nom_pat')->orderBy('id')->lazy(1000) as $p) {
                $parNom[$this->cle($p->nom_pat)][] = $p->id;
            }

            foreach (self::DOCUMENTS as $table => $colonne) {
                foreach (DB::table($table)->where('proprietaite_id', $hopital)->select('id', $colonne)->lazyById(500) as $doc) {
                    $candidats = $parNom[$this->cle($doc->{$colonne})] ?? [];
                    if (count($candidats) === 1) {
                        DB::table($table)->where('id', $doc->id)->update(['patient_id' => $candidats[0]]);
                    }
                }
            }
        }
    }

    private function cle(?string $nom): string
    {
        return mb_strtolower(trim(preg_replace('/\s+/u', ' ', (string) $nom)));
    }

    public function down(): void
    {
        foreach (['factures', 'ordonnances', 'hebergements'] as $nom) {
            Schema::table($nom, function (Blueprint $table) {
                $table->dropForeign(['patient_id']);
                $table->dropIndex(['patient_id']);
                $table->dropColumn('patient_id');
            });
        }
        if (! Schema::hasIndex('patients', ['proprietaite_id'])) {
            Schema::table('patients', fn (Blueprint $table) => $table->index('proprietaite_id'));
        }
        Schema::table('patients', function (Blueprint $table) {
            $table->dropUnique(['proprietaite_id', 'num_dossier']);
            $table->dropConstrainedForeignId('fusionne_vers_id');
            $table->dropColumn([
                'num_dossier', 'date_naissance', 'date_naissance_estimee', 'sexe', 'groupe_sanguin',
                'allergies', 'antecedents', 'contact_urgence_nom', 'contact_urgence_tel',
            ]);
        });
        Schema::dropIfExists('compteurs');
    }
};
