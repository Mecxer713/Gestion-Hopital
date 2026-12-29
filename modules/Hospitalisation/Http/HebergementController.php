<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Hospitalisation\Http;

use App\Http\Controllers\Controller;
use App\Support\Listes;
use App\Support\Tableau;
use App\Support\Tenant;
use Illuminate\Http\Request;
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
        // La plateforme suit les lits, sans lire le motif médical.
        $plateforme = auth()->user()->hasRole('SuperAdmin');

        return Tableau::de(Hebergement::latest()->latest('id')->withExists(['factures as facture' => fn ($q) => $q->where('statut', '!=', Facture::ANNULEE)]), 'HEBERGEMENTS')
            ->chercher('Patient, fiche ou chambre', 'nomComplet', 'numF', 'numero')
            ->choix('sejour', 'Séjour', ['present' => 'Présent', 'sorti' => 'Sorti'], fn ($q, $s) => $q->whereNull('dateSortie', not: $s === 'sorti'))
            ->dates('dateCreation', 'Entrée')
            ->excel('hospitalisations', [
                'Entrée' => 'dateCreation', 'Patient' => 'nomComplet', 'Fiche' => 'numF', 'Chambre' => 'numero', 'Localisation' => 'localisation',
                ...($plateforme ? [] : ['Motif' => 'motif']), 'Sortie' => 'dateSortie', 'Issue' => 'issue',
            ])
            ->rendre('Hebergements/Index', 'hebergements', fn () => ['issues' => Listes::valeurs('hospitalisation.issues')],
                ligne: fn (Hebergement $h) => $plateforme ? $h->makeHidden('motif') : $h);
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
        $data = $request->validate(['issue' => ['nullable', Listes::regle('hospitalisation.issues')]]);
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
