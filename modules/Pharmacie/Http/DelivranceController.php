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
    public function index(Request $request)
    {
        $terme = trim((string) $request->input('search'));

        return Inertia::render('Pharmacie/Index', [
            'ordonnances' => Ordonnance::whereNotNull('valide_le')->latest('datedes')->latest('id')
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
                    'annulable' => ! $d->annulee_le && (! $d->facture || in_array($d->facture->statut, ['En attente', 'Créditée'], true)),
                ]),
            'filters' => $request->only('search'),
        ]);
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
