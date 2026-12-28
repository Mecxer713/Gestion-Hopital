<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Maternite\Http;

use App\Http\Controllers\Controller;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Modules\Maternite\Models\Accouchement;
use Modules\Maternite\Models\Grossesse;
use Modules\Maternite\Models\NouveauNe;
use Modules\Maternite\Models\SuiviGrossesse;
use Modules\Maternite\Services\MaterniteService;
use Modules\Patients\Models\Patient;

class GrossesseController extends Controller
{
    public function __construct(private MaterniteService $maternite) {}

    public function index(Request $request)
    {
        $filtres = $request->validate(['search' => 'nullable|string|max:255', 'statut' => ['nullable', Rule::in([Grossesse::EN_COURS, Grossesse::ACCOUCHEE, Grossesse::INTERROMPUE])]]);

        return Inertia::render('Maternite/Index', [
            'grossesses' => Grossesse::with('patient:id,nom_pat,num_dossier,tel_pat', 'suivis:id,grossesse_id,date,type,prochaine_visite')
                ->where('statut', $filtres['statut'] ?? Grossesse::EN_COURS)
                ->when($filtres['search'] ?? null, fn ($q, $t) => $q->whereHas('patient', fn ($q) => $q->whereLike('nom_pat', "%{$t}%")->orWhereLike('num_dossier', "%{$t}%")))
                ->orderBy('terme_prevu', ($filtres['statut'] ?? Grossesse::EN_COURS) === Grossesse::EN_COURS ? 'asc' : 'desc')->paginate(20)->withQueryString()
                ->through(fn (Grossesse $g) => [
                    ...$g->only(['id', 'patient', 'statut', 'risques']), 'terme_prevu' => $g->terme_prevu->toDateString(), 'age' => $g->age(),
                    'visites' => $g->suivis->where('type', 'Prénatale')->count(), 'prochaine_visite' => $g->suivis->last()?->prochaine_visite?->toDateString(),
                ]),
            'filters' => $filtres,
        ]);
    }

    public function create(Request $request)
    {
        $patient = $request->filled('patient') ? Patient::find($request->integer('patient')) : null;

        return Inertia::render('Maternite/Create', ['patient' => $patient?->only(['id', 'nom_pat', 'num_dossier'])]);
    }

    public function store(Request $request)
    {
        $grossesse = $this->maternite->ouvrir($request->validate([
            'patient_id' => ['required', 'integer', Tenant::exists('patients')],
            'dernieres_regles' => 'nullable|required_without:terme_prevu|date|before_or_equal:today|after:-310 days',
            'terme_prevu' => 'nullable|date|after:-30 days|before:+290 days',
            'gestite' => 'nullable|integer|between:1,30',
            'parite' => 'nullable|integer|between:0,30',
            'risques' => 'nullable|string|max:5000',
        ], ['dernieres_regles.required_without' => 'Donnez la date des dernières règles ou le terme prévu.']));

        return redirect()->route('maternite.show', $grossesse)->with('success', 'Suivi de grossesse ouvert.');
    }

    public function show(Request $request, Grossesse $grossesse)
    {
        $grossesse->load('patient:id,nom_pat,num_dossier,tel_pat,groupe_sanguin,allergies,date_naissance,age_pat', 'suivis.auteur:id,name', 'accouchement.enfants.patient:id,nom_pat,num_dossier');
        $grossesse->patient->makeVisible(['groupe_sanguin', 'allergies']);
        $grossesse->suivis->each(fn (SuiviGrossesse $s) => $s->setAttribute('age', $s->type === 'Prénatale' ? $grossesse->age($s->date) : null));

        return Inertia::render('Maternite/Show', [
            'grossesse' => $grossesse,
            'age' => $grossesse->age($grossesse->accouchement?->date),
            'listes' => ['types' => SuiviGrossesse::TYPES, 'albuminurie' => SuiviGrossesse::ALBUMINURIE, 'modes' => Accouchement::MODES, 'etats_mere' => Accouchement::ETATS_MERE, 'etats' => NouveauNe::ETATS],
            'praticien' => $request->user()->name,
            'soignant' => $request->user()->hasAnyRole(['Médecin', 'Infirmier']),
        ]);
    }

    public function update(Request $request, Grossesse $grossesse)
    {
        $grossesse->update($request->validate([
            'terme_prevu' => 'required|date', 'gestite' => 'nullable|integer|between:1,30', 'parite' => 'nullable|integer|between:0,30', 'risques' => 'nullable|string|max:5000',
        ]));

        return redirect()->back()->with('success', 'Suivi mis à jour.');
    }

    public function visite(Request $request, Grossesse $grossesse)
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(SuiviGrossesse::TYPES)],
            'date' => 'required|date|before_or_equal:today',
            'poids' => 'nullable|numeric|between:25,300',
            'ta_systolique' => 'nullable|integer|between:50,300',
            'ta_diastolique' => 'nullable|integer|between:20,200|lt:ta_systolique',
            'hauteur_uterine' => 'nullable|integer|between:5,60',
            'coeur_foetal' => 'nullable|integer|between:50,250',
            'albuminurie' => ['nullable', Rule::in(SuiviGrossesse::ALBUMINURIE)],
            'observations' => 'nullable|string|max:5000',
            'prochaine_visite' => 'nullable|date|after:date',
        ]);
        if (($data['type'] === 'Prénatale') !== ($grossesse->statut === Grossesse::EN_COURS)) {
            throw ValidationException::withMessages(['type' => 'Une visite prénatale précède l\'accouchement, une visite postnatale le suit.']);
        }
        $grossesse->suivis()->create([...$data, 'user_id' => $request->user()->id]);

        return redirect()->back()->with('success', 'Visite enregistrée.');
    }

    public function accoucher(Request $request, Grossesse $grossesse)
    {
        $data = $request->validate([
            'date' => 'required|date|before_or_equal:now|after:-1 year',
            'mode' => ['required', Rule::in(Accouchement::MODES)],
            'etat_mere' => ['required', Rule::in(Accouchement::ETATS_MERE)],
            'pertes_sang' => 'nullable|integer|between:0,10000',
            'complications' => 'nullable|required_if:etat_mere,Complications|string|max:5000',
            'praticien' => 'required|string|max:255',
            'enfants' => 'required|array|min:1|max:6',
            'enfants.*.sexe' => 'required|in:M,F',
            'enfants.*.etat' => ['required', Rule::in(NouveauNe::ETATS)],
            'enfants.*.poids' => 'required|integer|between:300,7000',
            'enfants.*.taille' => 'nullable|integer|between:20,65',
            'enfants.*.apgar_1' => 'nullable|integer|between:0,10',
            'enfants.*.apgar_5' => 'nullable|integer|between:0,10',
        ], [], ['enfants.*.poids' => 'poids', 'enfants.*.sexe' => 'sexe', 'enfants.*.taille' => 'taille', 'enfants.*.apgar_1' => 'Apgar à 1 minute', 'enfants.*.apgar_5' => 'Apgar à 5 minutes']);
        $enfants = $data['enfants'];
        unset($data['enfants']);
        $this->maternite->accoucher($grossesse, $data, $enfants);

        return redirect()->back()->with('success', 'Accouchement enregistré. Le dossier de chaque enfant né vivant est ouvert.');
    }

    /** Grossesse qui se termine sans accouchement dans l'hôpital. */
    public function clore(Request $request, Grossesse $grossesse)
    {
        abort_unless($grossesse->statut === Grossesse::EN_COURS, 409, 'Cette grossesse n\'est plus en cours.');
        $grossesse->update([...$request->validate(['motif_fin' => 'required|string|max:255'], [], ['motif_fin' => 'motif']), 'statut' => Grossesse::INTERROMPUE]);

        return redirect()->back()->with('success', 'Suivi clos.');
    }
}
