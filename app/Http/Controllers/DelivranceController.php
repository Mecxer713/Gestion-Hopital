<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace App\Http\Controllers;

use App\Models\Delivrance;
use App\Models\Ordonnance;
use App\Models\OrdonnanceLigne;
use App\Models\Produit;
use App\Services\FacturationService;
use App\Services\OrdonnanceService;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Inertia\Inertia;

class DelivranceController extends Controller
{
    public function __construct(private OrdonnanceService $service) {}

    /** Ordonnances qui ont encore quelque chose à délivrer, puis dernières délivrances. */
    public function index(Request $request)
    {
        $terme = trim((string) $request->input('search'));

        return Inertia::render('Pharmacie/Index', [
            'ordonnances' => Ordonnance::latest('datedes')->latest('id')
                ->whereHas('lignes', fn ($q) => $q->whereColumn('quantite_delivree', '<', 'quantite'))
                ->when($terme !== '', fn ($q) => $q->where(fn ($q) => $q
                    ->whereLike('num_ordonnance', "%{$terme}%")->orWhereLike('nom_malade', "%{$terme}%")))
                ->paginate(15, ['id', 'num_ordonnance', 'nom_malade', 'nom_medecin', 'datedes', 'medicaments'])->withQueryString(),
            'delivrances' => Delivrance::with('ordonnance:id,num_ordonnance,nom_malade', 'facture:id,num_facture,statut', 'user:id,name')
                ->latest('id')->limit(15)->get()
                ->map(fn (Delivrance $d) => [
                    'id' => $d->id,
                    'date' => $d->created_at->format('Y-m-d H:i'),
                    'ordonnance' => $d->ordonnance?->num_ordonnance,
                    'patient' => $d->ordonnance?->nom_malade,
                    'agent' => $d->user?->name,
                    'facture' => $d->facture?->num_facture,
                    'statut' => $d->annulee_le ? 'Annulée' : $d->facture?->statut,
                    'annulable' => ! $d->annulee_le && (! $d->facture || $d->facture->statut === 'En attente'),
                ]),
            'filters' => $request->only('search'),
        ]);
    }

    public function create(Ordonnance $ordonnance, FacturationService $facturation)
    {
        return Inertia::render('Pharmacie/Delivrer', [
            'ordonnance' => $ordonnance->only(['id', 'num_ordonnance', 'nom_malade', 'age', 'poids', 'nom_medecin', 'datedes', 'alerte_allergie']),
            // Le pharmacien doit voir les allergies avant de remettre un médicament.
            'allergies' => $ordonnance->patient?->allergies,
            'lignes' => $ordonnance->lignes->filter(fn (OrdonnanceLigne $l) => $l->quantite > $l->quantite_delivree)->values(),
            'produits' => Produit::withSum(['lots as disponible' => fn ($q) => $q->disponibles()->reorder()], 'quantite')
                ->orderBy('designation_prod')->get(['id', 'designation_prod', 'unite_mesure', 'prix_unitaire']),
            'devise' => $facturation->deviseParDefaut(Tenant::current()),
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
        $this->service->annulerDelivrance($delivrance);

        return redirect()->back()->with('success', 'Délivrance annulée, médicaments remis en stock.');
    }
}
