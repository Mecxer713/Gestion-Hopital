<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Laboratoire\Http;

use App\Droits\Droits;
use App\Http\Controllers\Controller;
use App\Notifications\Avis;
use App\Support\Acte;
use App\Support\Listes;
use App\Support\Numero;
use App\Support\Tableau;
use App\Support\Tenant;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Modules\Laboratoire\Models\ExamenLabo;
use Modules\Laboratoire\Models\ModeleExamen;
use Modules\Patients\Models\Patient;

class LaboController extends Controller
{
    public function index()
    {
        return Tableau::de(ExamenLabo::with('patient:id,nom_pat,num_dossier')->orderByRaw('case when urgent and valide_le is null then 0 else 1 end')->latest()->latest('id'), 'LABO')
            ->chercher('Patient, dossier ou numéro', 'num_examen', 'patient.nom_pat', 'patient.num_dossier')
            ->choix('type', 'Type', Listes::toutes('laboratoire.types'), 'type_examen')
            ->choix('statut', 'Statut', ExamenLabo::STATUTS)
            ->dates('created_at', 'Demandé')
            ->excel('examens-laboratoire', [
                'N° examen' => 'num_examen', 'Demandé le' => 'created_at', 'Dossier' => 'patient.num_dossier', 'Patient' => 'patient.nom_pat', 'Type' => 'type_examen', 'Urgent' => 'urgent',
                'Prescripteur' => 'medecin_prescripteur', 'Prélèvement' => 'nature_prelevement', 'Prélevé le' => 'preleve_le', 'Statut' => 'statut', 'Validé le' => 'valide_le',
            ])
            ->rendre('Labo/Index', 'examens');
    }

    public function create(Request $request)
    {
        $user = $request->user();
        $patient = $request->filled('patient') ? Patient::find($request->integer('patient')) : null;

        return Inertia::render('Labo/Create', [
            'patient' => $patient?->only(['id', 'nom_pat', 'num_dossier']),
            'modeles' => ModeleExamen::orderBy('nom')->get(['id', 'nom', 'type_examen']),
            'types' => Listes::valeurs('laboratoire.types'),
            'medecin' => $user->hasRole('Médecin') ? $user->name : '',
        ]);
    }

    public function store(Request $request)
    {
        $examen = ExamenLabo::create([
            ...$request->validate($this->regles()),
            'prescripteur_id' => $request->user()->id,
            'num_examen' => Numero::suivant(Tenant::id(), 'examen', 'EX', 'examen_labos', 'num_examen'),
        ]);
        Avis::envoyer(app(Droits::class)->personnes('LABO:UPDATE'), 'Nouvelle demande d\'examen', "Examen {$examen->num_examen}, {$examen->type_examen}", route('labo.edit', $examen, false), (bool) $examen->urgent);

        return redirect()->route('labo.index')->with('success', "Examen {$examen->num_examen} créé avec succès.");
    }

    public function edit(ExamenLabo $labo)
    {
        return Inertia::render('Labo/Edit', [
            'examen' => $labo->load('resultats', 'validePar:id,name', 'avenants'),
            'modifiable' => ! $labo->estValide() && auth()->user()->can('LABO:UPDATE'),
            'prelevements' => Listes::valeurs('laboratoire.prelevements'),
            'patient' => $labo->patient?->only(['id', 'nom_pat', 'num_dossier']),
            // Tant que rien n'est saisi, les paramètres du modèle sont proposés.
            'parametres' => $labo->resultats->isEmpty() ? ($labo->modele?->parametres ?? []) : [],
            'types' => Listes::valeurs('laboratoire.types'),
            'statuts' => ExamenLabo::STATUTS,
        ]);
    }

    /** Met à jour l'examen et remplace la liste de ses résultats. */
    public function update(Request $request, ExamenLabo $labo)
    {
        $validated = $request->validate([
            ...$this->regles(),
            'resultats' => 'present|array|max:100',
            'resultats.*.parametre' => 'required|string|max:255',
            'resultats.*.valeur' => 'nullable|string|max:255',
            'resultats.*.unite' => 'nullable|string|max:255',
            'resultats.*.valeur_min' => 'nullable|numeric|between:-999999999,999999999',
            'resultats.*.valeur_max' => 'nullable|numeric|between:-999999999,999999999',
            'resultats.*.valeur_reference' => 'nullable|string|max:255',
            'resultats.*.interpretation' => 'nullable|string|max:2000',
            'resultats.*.anormal' => 'boolean',
        ]);

        // Un paramètre du modèle laissé vide n'a simplement pas été mesuré.
        $resultats = array_values(array_filter($validated['resultats'], fn ($r) => filled($r['valeur'] ?? null)));
        if ($validated['statut'] === 'Terminé' && ! $resultats) {
            throw ValidationException::withMessages(['resultats' => 'Saisissez au moins un résultat avant de terminer l\'examen.']);
        }

        if ($labo->estValide()) {
            $labo->refuserModification();
        }
        DB::transaction(function () use ($labo, $validated, $resultats) {
            $labo->update(collect($validated)->except('resultats')->all());
            $labo->resultats()->delete();
            $labo->resultats()->createMany(array_map(fn ($r) => [...$r, 'anormal' => $this->estAnormal($r)], $resultats));
        });

        return redirect()->route('labo.index')->with('success', 'Examen mis à jour avec succès.');
    }

    /** Heure du prélèvement : elle s'imprime sur l'étiquette du tube. */
    public function prelever(Request $request, ExamenLabo $labo)
    {
        $data = $request->validate(['nature_prelevement' => ['required', Listes::regle('laboratoire.prelevements')]]);
        $labo->update([...$data, 'preleve_le' => now(), 'preleve_par_id' => $request->user()->id, 'statut' => $labo->statut === 'En attente' ? 'En cours' : $labo->statut]);

        return redirect()->back()->with('success', 'Prélèvement enregistré.');
    }

    /** Les résultats deviennent visibles dans le dossier et le prescripteur est prévenu. */
    public function valider(Request $request, ExamenLabo $labo)
    {
        if (! $labo->resultats()->exists()) {
            throw ValidationException::withMessages(['resultats' => 'Saisissez au moins un résultat avant de valider l\'examen.']);
        }
        $labo->valider($request->user(), ['statut' => 'Terminé']);
        Acte::realise($labo, $labo->patient_id, array_filter([$labo->modele_examen_id ? "labo:modele:{$labo->modele_examen_id}" : null, "labo:{$labo->type_examen}", 'labo']),
            $labo->modele?->nom ?? "Examen de laboratoire, {$labo->type_examen}", 'Laboratoire');
        Avis::envoyer($labo->prescripteur, 'Résultats disponibles', "Examen {$labo->num_examen}, {$labo->type_examen}", route('labo.edit', $labo, false), $labo->resultats()->where('anormal', true)->exists());

        return redirect()->back()->with('success', 'Résultats validés. Le prescripteur est prévenu.');
    }

    public function avenant(Request $request, ExamenLabo $labo)
    {
        $labo->ajouterAvenant($request->user(), ...$request->validate(['motif' => 'required|string|max:255', 'texte' => 'required|string|max:10000']));
        Avis::envoyer($labo->prescripteur, 'Résultat rectifié', "Examen {$labo->num_examen} : un avenant a été ajouté.", route('labo.edit', $labo, false), true);

        return redirect()->back()->with('success', 'Avenant ajouté, le prescripteur est prévenu.');
    }

    public function destroy(ExamenLabo $labo)
    {
        $labo->delete();

        return redirect()->route('labo.index')->with('success', 'Examen supprimé avec succès.');
    }

    public function pdf(ExamenLabo $labo)
    {
        if (! $labo->estValide()) {
            return redirect()->back()->with('error', 'Le compte rendu est disponible quand les résultats sont validés.');
        }

        return Pdf::loadView('laboratoire::examen', ['examen' => $labo->load('resultats', 'patient', 'validePar', 'avenants'), 'hopital' => $labo->proprietaite])
            ->stream("examen-{$labo->num_examen}.pdf");
    }

    /** Une valeur chiffrée se compare aux bornes ; sinon le laborantin décide. */
    private function estAnormal(array $r): bool
    {
        $valeur = str_replace([',', ' '], ['.', ''], $r['valeur']);
        $min = $r['valeur_min'] ?? null;
        $max = $r['valeur_max'] ?? null;

        if (! is_numeric($valeur) || ($min === null && $max === null)) {
            return (bool) ($r['anormal'] ?? false);
        }

        return ($min !== null && $valeur < $min) || ($max !== null && $valeur > $max);
    }

    private function regles(): array
    {
        return [
            'patient_id' => ['required', 'integer', Tenant::exists('patients')],
            'modele_examen_id' => ['nullable', 'integer', Rule::exists('modeles_examen', 'id')->where('proprietaite_id', Tenant::id())],
            'medecin_prescripteur' => 'nullable|string|max:255',
            'type_examen' => 'required|string|max:255',
            'description' => 'nullable|string|max:5000',
            'urgent' => 'boolean',
            'statut' => ['required', Rule::in(ExamenLabo::STATUTS)],
        ];
    }
}
