<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Pharmacie\Http;

use App\Http\Controllers\Controller;
use App\Support\Devise;
use App\Support\Tableau;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Modules\Pharmacie\Models\Delivrance;
use Modules\Pharmacie\Services\DelivranceService;
use Modules\Soins\Models\Ordonnance;
use Modules\Soins\Models\OrdonnanceLigne;
use Modules\Stock\Models\Produit;

class DelivranceController extends Controller
{
    public function __construct(private DelivranceService $service) {}

    /** Ordonnances qui ont encore quelque chose à délivrer, puis dernières délivrances. */
    public function index()
    {
        return Tableau::de(
            Ordonnance::whereNotNull('valide_le')->latest('datedes')->latest('id')->whereHas('lignes', fn ($q) => $q->whereColumn('quantite_delivree', '<', 'quantite'))
                ->select(['id', 'num_ordonnance', 'nom_malade', 'nom_medecin', 'datedes', 'medicaments']), 'DELIVRANCES')
            ->chercher('Patient, médecin ou numéro', 'num_ordonnance', 'nom_malade', 'nom_medecin')
            ->dates('datedes', 'Prescription')
            ->excel('ordonnances-a-delivrer', ['Date' => 'datedes', 'Ordonnance' => 'num_ordonnance', 'Patient' => 'nom_malade', 'Médecin' => 'nom_medecin', 'Médicaments' => 'medicaments'])
            ->rendre('Pharmacie/Index', 'ordonnances', fn () => ['delivrances' => $this->delivrances()->limit(10)->get()->map($this->ligne(...))]);
    }

    /** Les délivrances faites, avec leur facture. */
    public function historique()
    {
        return Tableau::de($this->delivrances(), 'DELIVRANCES')
            ->chercher('Patient, ordonnance, facture ou agent', 'ordonnance.nom_malade', 'ordonnance.num_ordonnance', 'facture.num_facture', 'user.name')
            ->choix('etat', 'État', ['faite' => 'Délivrée', 'annulee' => 'Annulée'], fn ($q, $etat) => $q->whereNull('annulee_le', not: $etat === 'annulee'))
            ->dates('created_at', 'Délivré')
            ->excel('delivrances', [
                'Date' => 'created_at', 'Ordonnance' => 'ordonnance.num_ordonnance', 'Patient' => 'ordonnance.nom_malade', 'Agent' => 'user.name', 'Facture' => 'facture.num_facture', 'Statut' => $this->statut(...),
            ])
            ->rendre('Pharmacie/Historique', 'delivrances', par: 20, ligne: $this->ligne(...));
    }

    private function delivrances()
    {
        return Delivrance::with('ordonnance:id,num_ordonnance,nom_malade', 'facture:id,num_facture,statut', 'user:id,name')->latest('id');
    }

    private function statut(Delivrance $d): ?string
    {
        return $d->annulee_le ? 'Annulée' : $d->facture?->statut;
    }

    private function ligne(Delivrance $d): array
    {
        return [
            'id' => $d->id,
            'date' => $d->created_at->format('Y-m-d H:i'),
            'ordonnance' => $d->ordonnance?->num_ordonnance,
            'patient' => $d->ordonnance?->nom_malade,
            'agent' => $d->user?->name,
            'facture' => $d->facture?->num_facture,
            'statut' => $this->statut($d),
            'annulable' => ! $d->annulee_le && (! $d->facture || in_array($d->facture->statut, ['En attente', 'Créditée'], true)),
        ];
    }

    public function create(Ordonnance $ordonnance)
    {
        return Inertia::render('Pharmacie/Delivrer', [
            'ordonnance' => $ordonnance->only(['id', 'num_ordonnance', 'nom_malade', 'age', 'poids', 'nom_medecin', 'datedes', 'alerte_allergie']),
            // Le pharmacien doit voir les allergies avant de remettre un médicament.
            'allergies' => $ordonnance->patient?->allergies,
            'lignes' => $ordonnance->lignes->filter(fn (OrdonnanceLigne $l) => $l->quantite > $l->quantite_delivree)->values(),
            'produits' => Produit::withSum(['lots as disponible' => fn ($q) => $q->disponibles()->reorder()], 'quantite')
                ->orderBy('designation_prod')->get(['id', 'designation_prod', 'unite_mesure', 'prix_unitaire']),
            'devise' => Devise::parDefaut(Tenant::current()),
        ]);
    }

    public function store(Request $request, Ordonnance $ordonnance)
    {
        $data = $request->validate([
            'allergie_confirmee' => 'boolean',
            'lignes' => 'required|array|min:1|max:50',
            'lignes.*.id' => 'required|integer|distinct',
            'lignes.*.produit_id' => ['required', 'integer', Tenant::exists('produits')],
            'lignes.*.quantite' => 'required|integer|min:1|max:9999',
        ], [], ['lignes.*.produit_id' => 'produit', 'lignes.*.quantite' => 'quantité']);

        $delivrance = $this->service->delivrer($ordonnance, $data['lignes'], $request->boolean('allergie_confirmee'), $request->user());

        return redirect()->route('delivrances.index')->with('success', $delivrance->facture
            ? "Médicaments sortis du stock. Facture {$delivrance->facture->num_facture} à régler à la caisse."
            : 'Médicaments sortis du stock.');
    }

    public function annuler(Delivrance $delivrance)
    {
        $this->service->annuler($delivrance);

        return redirect()->back()->with('success', 'Délivrance annulée, médicaments remis en stock.');
    }
}
