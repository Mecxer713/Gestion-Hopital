<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Facturation\Http;

use App\Http\Controllers\Controller;
use App\Support\Tenant;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Modules\Facturation\Models\Couverture;
use Modules\Facturation\Models\FacturePayeur;
use Modules\Facturation\Models\ReleveEntreprise;
use Modules\Facturation\Services\ConventionService;
use Modules\Patients\Models\Entreprise;

class EntrepriseController extends Controller
{
    public function __construct(private ConventionService $conventions) {}

    public function index()
    {
        return Inertia::render('Entreprises/Index', [
            'entreprises' => Entreprise::withCount('patients')->orderBy('nom_entrep')->get(),
            'types' => Entreprise::TYPES,
        ]);
    }

    public function store(Request $request)
    {
        $entreprise = Entreprise::create($this->valider($request));

        return redirect()->route('entreprises.show', $entreprise)->with('success', 'Payeur ajouté.');
    }

    public function show(Entreprise $entreprise)
    {
        return Inertia::render('Entreprises/Show', [
            'entreprise' => $entreprise,
            'a_relever' => $this->conventions->aRelever($entreprise)->get()->sortBy('facture.date_facture')->map(fn (FacturePayeur $p) => [
                ...$p->facture->only(['id', 'date_facture', 'num_facture', 'nom_patient', 'devise']), 'num_affilie' => $p->num_affilie, 'montant' => $p->montant,
            ])->values(),
            'types' => Entreprise::TYPES,
            'releves' => ReleveEntreprise::where('entreprise_id', $entreprise->id)->withCount('lignes as factures_count')->latest('id')->get(),
        ]);
    }

    /** Un nouveau taux ne change pas les factures déjà établies. */
    public function update(Request $request, Entreprise $entreprise)
    {
        $entreprise->update($this->valider($request, $entreprise));

        return redirect()->back()->with('success', 'Payeur mis à jour.');
    }

    public function destroy(Entreprise $entreprise)
    {
        if ($entreprise->patients()->exists() || Couverture::where('entreprise_id', $entreprise->id)->exists()) {
            return redirect()->back()->with('error', 'Des patients sont rattachés à ce payeur. Suspendez-le plutôt.');
        }
        $entreprise->delete();

        return redirect()->route('entreprises.index')->with('success', 'Payeur supprimé.');
    }

    public function genererReleve(Request $request, Entreprise $entreprise)
    {
        $data = $request->validate(['mois' => 'required|date_format:Y-m|before_or_equal:' . now()->format('Y-m')]);
        $releves = $this->conventions->generer($entreprise, Carbon::createFromFormat('!Y-m', $data['mois']));

        return redirect()->back()->with('success', 'Relevé créé : ' . $releves->pluck('num_releve')->join(', ') . '.');
    }

    public function reglerReleve(Request $request, ReleveEntreprise $releve)
    {
        $data = $request->validate([
            'date' => 'required|date|before_or_equal:today',
            'reference' => 'nullable|string|max:100',
        ]);
        $this->conventions->regler($releve, $data['date'], $data['reference'] ?? null, $request->user());

        return redirect()->back()->with('success', "Relevé {$releve->num_releve} réglé.");
    }

    public function supprimerReleve(ReleveEntreprise $releve)
    {
        $this->conventions->supprimer($releve);

        return redirect()->back()->with('success', 'Relevé supprimé. Ses factures peuvent être relevées à nouveau.');
    }

    public function pdfReleve(ReleveEntreprise $releve)
    {
        $releve->load('entreprise', 'lignes.facture');

        return Pdf::loadView('facturation::releve', ['releve' => $releve, 'hopital' => $releve->proprietaite])
            ->download("releve-{$releve->num_releve}.pdf");
    }

    private function valider(Request $request, ?Entreprise $entreprise = null): array
    {
        $data = $request->validate([
            'nom_entrep' => ['required', 'string', 'max:255', Tenant::unique('entreprises', 'nom_entrep')->withoutTrashed()->ignore($entreprise)],
            'telephone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'adresse' => 'nullable|string|max:255',
            'type' => ['required', Rule::in(Entreprise::TYPES)],
            'taux_prise_en_charge' => 'required|numeric|min:0|max:100',
            'actif' => 'boolean',
        ]);

        return [...$data, 'telephone' => $data['telephone'] ?? '', 'adresse' => $data['adresse'] ?? ''];
    }
}
