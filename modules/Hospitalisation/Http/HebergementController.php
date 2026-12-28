<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Hospitalisation\Http;

use App\Http\Controllers\Controller;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Modules\Facturation\Models\Facture;
use Modules\Hospitalisation\Models\Chambre;
use Modules\Hospitalisation\Models\Hebergement;
use Modules\Hospitalisation\Services\HebergementService;
use Modules\Soins\Models\Fiche;

class HebergementController extends Controller
{
    private const SANS_PRIX = 'Séjour non facturé : une des chambres n\'a pas de prix journalier. Renseignez-le, puis cliquez sur « Facturer le séjour ».';

    public function __construct(private HebergementService $service) {}

    public function index()
    {
        return Inertia::render('Hebergements/Index', [
            'hebergements' => Hebergement::latest()
                ->withExists(['factures as facture' => fn ($q) => $q->where('statut', '!=', Facture::ANNULEE)])
                ->paginate(10)
                // La plateforme suit les lits, sans lire le motif médical.
                ->through(fn (Hebergement $h) => auth()->user()->hasRole('SuperAdmin') ? $h->makeHidden('motif') : $h),
            'issues' => Hebergement::ISSUES,
        ]);
    }

    public function create()
    {
        return Inertia::render('Hebergements/Create', [
            'fiches'   => Fiche::latest()->get(['id', 'numF', 'nomComplet']),
            'chambres' => Chambre::where('etat', false)->get(['id', 'numero', 'localisation', 'capacite']),
        ]);
    }

    public function store(Request $request)
    {
        $this->service->admettre($this->valider($request));

        return redirect()->route('hebergements.index')->with('success', 'Hébergement créé avec succès.');
    }

    public function edit(Hebergement $hebergement)
    {
        return Inertia::render('Hebergements/Edit', [
            'hebergement' => $hebergement,
            'fiches'      => Fiche::latest()->get(['id', 'numF', 'nomComplet']),
            'chambres'    => Chambre::all(['id', 'numero', 'localisation', 'capacite', 'etat']),
        ]);
    }

    public function update(Request $request, Hebergement $hebergement)
    {
        $this->service->modifier($hebergement, $this->valider($request));

        return redirect()->route('hebergements.index')->with('success', 'Hébergement mis à jour avec succès.');
    }

    /** Enregistre la sortie du patient et libère son lit. */
    public function sortie(Request $request, Hebergement $hebergement)
    {
        $data = $request->validate(['issue' => ['nullable', Rule::in(Hebergement::ISSUES)]]);
        if ($hebergement->dateSortie) {
            return redirect()->back()->with('error', 'La sortie de ce patient est déjà enregistrée.');
        }

        $facture = $this->service->enregistrerSortie($hebergement, now()->toDateString(), $data['issue'] ?? null);

        return $facture
            ? redirect()->back()->with('success', "Sortie enregistrée, le lit est libéré. Facture {$facture->num_facture} préparée.")
            : redirect()->back()->with('warning', self::SANS_PRIX);
    }

    /** Facture un séjour terminé qui ne l'a pas été à la sortie. */
    public function facturer(Hebergement $hebergement)
    {
        $facture = $this->service->facturer($hebergement);

        return $facture
            ? redirect()->route('factures.show', $facture)->with('success', 'Facture du séjour préparée.')
            : redirect()->back()->with('error', self::SANS_PRIX);
    }

    public function destroy(Hebergement $hebergement)
    {
        $this->service->supprimer($hebergement);

        return redirect()->route('hebergements.index')->with('success', 'Hébergement supprimé avec succès.');
    }

    private function valider(Request $request): array
    {
        return $request->validate([
            'dateCreation' => 'required|date',
            'numF'         => ['required', 'string', Tenant::exists('fiches', 'numF')],
            'chambre_id'   => ['required', 'integer', Tenant::exists('chambres')],
            'motif'        => 'required|string|max:2000',
        ]);
    }
}
