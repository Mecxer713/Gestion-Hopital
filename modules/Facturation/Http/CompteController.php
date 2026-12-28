<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Facturation\Http;

use App\Http\Controllers\Controller;
use App\Modules\Extensions;
use App\Support\Devise;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Modules\Facturation\Models\ActeFacturable;
use Modules\Facturation\Models\ComptePatient;
use Modules\Facturation\Services\CompteService;
use Modules\Facturation\Services\PayeurService;
use Modules\Patients\Models\Patient;

/** Compte du patient : actes en attente, comptes ouverts et facture. */
class CompteController extends Controller
{
    public function __construct(private CompteService $comptes) {}

    /** Patients qui ont des actes à facturer. */
    public function index()
    {
        $page = ActeFacturable::aFacturer()->groupBy('patient_id')->selectRaw('patient_id, count(*) as actes, sum(case when prix is null then 1 else 0 end) as sans_prix, max(realise_le) as dernier')
            ->orderByDesc('dernier')->paginate(20);
        $patients = Patient::whereIn('id', $page->pluck('patient_id'))->get(['id', 'nom_pat', 'num_dossier'])->keyBy('id');
        $totaux = ActeFacturable::aFacturer()->whereIn('patient_id', $page->pluck('patient_id'))->whereNotNull('devise')->groupBy('patient_id', 'devise')
            ->selectRaw('patient_id, devise, sum(quantite * prix) as total')->toBase()->get()->groupBy('patient_id');
        $ouverts = ComptePatient::ouverts()->whereIn('patient_id', $page->pluck('patient_id'))->get()->groupBy('patient_id');

        return Inertia::render('Comptes/Index', [
            'comptes' => $page->through(fn ($l) => [
                'id' => $l->patient_id, 'patient' => $patients[$l->patient_id]?->nom_pat, 'num_dossier' => $patients[$l->patient_id]?->num_dossier,
                'actes' => (int) $l->actes, 'sans_prix' => (int) $l->sans_prix, 'compte' => ($ouverts[$l->patient_id] ?? collect())->pluck('type')->unique()->join(', '),
                'totaux' => ($totaux[$l->patient_id] ?? collect())->map(fn ($t) => ['devise' => $t->devise, 'total' => (float) $t->total])->values(),
            ]),
        ]);
    }

    public function show(Patient $patient)
    {
        return Inertia::render('Comptes/Show', [
            'patient' => $patient->only(['id', 'nom_pat', 'num_dossier']),
            'comptes' => ComptePatient::where('patient_id', $patient->id)->latest('id')->limit(20)->get(),
            'actes' => ActeFacturable::with('facture:id,num_facture', 'compte:id,numero')->where('patient_id', $patient->id)
                ->orderByRaw("case when statut = 'À facturer' then 0 else 1 end")->latest('realise_le')->limit(200)->get(),
            // Ce qui sera compté à la sortie, comme les nuits d'un séjour en cours.
            'provisoire' => array_merge(...array_values(Extensions::appeler('compte.provisoire', $patient)), ...[[]]),
            'payeurs' => app(PayeurService::class)->pour($patient),
            'devises' => Devise::autorisees(Tenant::current()),
        ]);
    }

    public function facturer(Request $request, Patient $patient)
    {
        $data = $request->validate(['actes' => 'required|array|min:1', 'actes.*' => 'integer']);
        $factures = $this->comptes->facturer($patient, $data['actes']);

        return $factures->count() === 1
            ? redirect()->route('factures.show', $factures[0])->with('success', "Facture {$factures[0]->num_facture} préparée.")
            : redirect()->back()->with('success', "{$factures->count()} factures préparées, une par devise.");
    }

    /** Donne un prix à un acte qui n'a pas de tarif, ou le corrige. */
    public function update(Request $request, ActeFacturable $acte)
    {
        $this->exigerEnAttente($acte);
        $acte->update($request->validate([
            'prix' => 'required|numeric|min:0|max:99999999', 'devise' => ['required', Rule::in(Devise::autorisees(Tenant::current()))], 'quantite' => 'required|numeric|min:0.01|max:99999',
        ]));

        return redirect()->back()->with('success', 'Prix enregistré.');
    }

    public function retirer(Request $request, ActeFacturable $acte)
    {
        $this->exigerEnAttente($acte);
        $acte->update([...$request->validate(['motif' => 'required|string|max:255']), 'statut' => ActeFacturable::ANNULE]);

        return redirect()->back()->with('success', 'Acte retiré du compte.');
    }

    private function exigerEnAttente(ActeFacturable $acte): void
    {
        if ($acte->statut !== ActeFacturable::A_FACTURER) {
            throw ValidationException::withMessages(['acte' => 'Cet acte n\'est plus en attente.']);
        }
    }
}
