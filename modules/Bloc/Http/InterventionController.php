<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Bloc\Http;

use App\Support\Listes;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Modules\Bloc\Models\Intervention;
use Modules\Bloc\Models\SalleBloc;
use Modules\Bloc\Services\BlocService;
use Modules\Patients\Models\Patient;

class InterventionController extends Controller
{
    public function __construct(private BlocService $bloc) {}

    /** Planning de la semaine, salle par salle. */
    public function index(Request $request)
    {
        $jour = Carbon::parse($request->validate(['semaine' => 'nullable|date'])['semaine'] ?? 'today')->startOfWeek();

        return Inertia::render('Bloc/Index', [
            'semaine' => $jour->toDateString(),
            'interventions' => Intervention::with('patient:id,nom_pat,num_dossier', 'chirurgien:id,name', 'salle:id,nom')
                ->whereBetween('debut', [$jour, $jour->copy()->endOfWeek()])->orderBy('debut')->get(['id', 'numero', 'patient_id', 'salle_id', 'chirurgien_id', 'intitule', 'debut', 'fin', 'statut', 'urgente']),
            'salles' => SalleBloc::orderBy('nom')->where('actif', true)->get(['id', 'nom']),
        ]);
    }

    public function create(Request $request)
    {
        $patient = $request->filled('patient') ? Patient::find($request->integer('patient')) : null;

        return Inertia::render('Bloc/Create', ['patient' => $patient?->only(['id', 'nom_pat', 'num_dossier', 'tel_pat']), ...$this->options()]);
    }

    public function store(Request $request)
    {
        $intervention = $this->bloc->programmer($request->validate(['patient_id' => ['required', 'integer', Tenant::exists('patients')], ...$this->regles()], [], $this->noms()));

        return redirect()->route('bloc.show', $intervention)->with('success', "Intervention {$intervention->numero} programmée.");
    }

    public function show(Intervention $intervention)
    {
        return Inertia::render('Bloc/Show', [
            'intervention' => $intervention->load('patient:id,nom_pat,num_dossier,allergies', 'salle:id,nom', 'chirurgien:id,name', 'equipe:id,name', 'validePar:id,name', 'avenants'),
            'liste' => Intervention::CONTROLES,
            ...$this->options($intervention->salle_id),
        ]);
    }

    /** Programmation tant qu'elle n'a pas commencé, préparation, puis compte rendu jusqu'à la signature. */
    public function update(Request $request, Intervention $intervention)
    {
        if ($intervention->estValide()) {
            $intervention->refuserModification();
        }
        $data = $request->validate([
            'partie' => 'required|in:programme,preparation,compte_rendu',
            ...match ($request->input('partie')) {
                'programme' => $this->regles($intervention),
                'preparation' => [
                    'preparation' => 'required|array:asa,jeun,consentement,bilan,groupe,note', 'preparation.asa' => 'nullable|integer|between:1,6',
                    'preparation.jeun' => 'boolean', 'preparation.consentement' => 'boolean', 'preparation.bilan' => 'boolean',
                    'preparation.groupe' => 'nullable|string|max:10', 'preparation.note' => 'nullable|string|max:5000',
                ],
                default => ['compte_rendu' => 'nullable|string|max:20000', 'consignes' => 'nullable|string|max:10000'],
            },
        ], [], $this->noms());
        $partie = $data['partie'];
        unset($data['partie']);
        if ($partie !== 'compte_rendu' && $intervention->statut !== Intervention::PROGRAMMEE) {
            throw ValidationException::withMessages(['partie' => 'L\'intervention a commencé : son programme et sa préparation ne changent plus.']);
        }
        if ($partie === 'compte_rendu') {
            abort_unless($request->user()->can('BLOC:EXECUTE'), 403);
        }
        $partie === 'programme' ? $this->bloc->programmer([...$data, 'patient_id' => $intervention->patient_id], $intervention) : $intervention->update($data);

        return redirect()->back()->with('success', 'Enregistré.');
    }

    public function controler(Request $request, Intervention $intervention, string $phase)
    {
        $points = $request->validate(['points' => 'required|array', 'points.*' => ['integer', Rule::in(array_keys(Intervention::CONTROLES[$phase][1]))]])['points'];
        $this->bloc->controler($intervention, $phase, $points, $request->user());

        return redirect()->back()->with('success', Intervention::CONTROLES[$phase][0].' : contrôle signé.');
    }

    public function commencer(Intervention $intervention)
    {
        $this->bloc->commencer($intervention);

        return redirect()->back()->with('success', 'Intervention commencée.');
    }

    public function terminer(Request $request, Intervention $intervention)
    {
        $this->bloc->terminer($intervention, $request->validate(['compte_rendu' => 'nullable|string|max:20000', 'consignes' => 'nullable|string|max:10000']));

        return redirect()->back()->with('success', 'Intervention terminée. L\'acte est ajouté au compte du patient.');
    }

    public function valider(Request $request, Intervention $intervention)
    {
        if ($intervention->statut !== Intervention::TERMINEE || blank($intervention->compte_rendu)) {
            throw ValidationException::withMessages(['validation' => 'Terminez l\'intervention et rédigez le compte rendu avant de signer.']);
        }
        $intervention->valider($request->user());

        return redirect()->back()->with('success', 'Compte rendu signé.');
    }

    public function avenant(Request $request, Intervention $intervention)
    {
        $intervention->ajouterAvenant($request->user(), ...$request->validate(['motif' => 'required|string|max:255', 'texte' => 'required|string|max:10000']));

        return redirect()->back()->with('success', 'Avenant ajouté.');
    }

    public function annuler(Request $request, Intervention $intervention)
    {
        $data = $request->validate(['motif_annulation' => 'required|string|max:255'], [], ['motif_annulation' => 'motif']);
        if ($intervention->statut !== Intervention::PROGRAMMEE) {
            throw ValidationException::withMessages(['partie' => 'Seule une intervention programmée s\'annule.']);
        }
        $intervention->update([...$data, 'statut' => Intervention::ANNULEE]);

        return redirect()->back()->with('success', 'Intervention annulée. La salle et l\'équipe sont libres.');
    }

    private function options(?int $salle = null): array
    {
        $personne = fn (User $u) => ['value' => $u->id, 'label' => $u->name];

        return [
            'salles' => SalleBloc::where(fn ($q) => $q->where('actif', true)->orWhere('id', $salle))->orderBy('nom')->get()->map(fn ($s) => ['value' => $s->id, 'label' => $s->nom]),
            'medecins' => User::duRole('Médecin')->map($personne),
            'personnel' => User::duRole('Médecin')->merge(User::duRole('Infirmier'))->map($personne)->sortBy('label')->values(),
            'types' => Listes::valeurs('bloc.types'), 'anesthesies' => Listes::valeurs('bloc.anesthesies'), 'fonctions' => Listes::valeurs('bloc.fonctions'),
        ];
    }

    private function regles(?Intervention $intervention = null): array
    {
        return [
            'intitule' => 'required|string|max:255',
            'type' => ['required', Listes::regle('bloc.types', $intervention?->type)],
            'urgente' => 'boolean',
            'anesthesie' => ['nullable', Listes::regle('bloc.anesthesies', $intervention?->anesthesie)],
            'salle_id' => ['required', 'integer', Tenant::exists('salles_bloc', 'id', false)],
            'chirurgien_id' => ['required', 'integer', Tenant::exists('users', 'id', false)],
            'debut' => 'required|date',
            'duree' => 'required|integer|min:10|max:1440',
            'equipe' => 'array|max:15',
            'equipe.*.user_id' => ['required', 'integer', 'distinct', Tenant::exists('users', 'id', false)],
            'equipe.*.fonction' => ['required', Rule::in(Listes::toutes('bloc.fonctions'))],
        ];
    }

    private function noms(): array
    {
        return ['salle_id' => 'salle', 'chirurgien_id' => 'chirurgien', 'debut' => 'heure', 'duree' => 'durée', 'equipe.*.user_id' => 'membre de l\'équipe', 'intitule' => 'intervention'];
    }
}
