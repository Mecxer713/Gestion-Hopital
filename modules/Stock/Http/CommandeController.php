<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Stock\Http;

use App\Http\Controllers\Controller;
use App\Support\Devise;
use App\Support\Tableau;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Modules\Stock\Models\Commande;
use Modules\Stock\Services\StockService;

class CommandeController extends Controller
{
    protected StockService $stockService;

    public function __construct(StockService $stockService)
    {
        $this->stockService = $stockService;
    }
    public function index()
    {
        return Tableau::de(Commande::latest()->latest('id'), 'COMMANDES')
            ->chercher('Numéro ou produit', 'num_cmd', 'nom_produit', 'num_produit')
            ->dates('date_creation', 'Commandé')
            ->excel('commandes', [
                'N° commande' => 'num_cmd', 'Date' => 'date_creation', 'Référence' => 'num_produit', 'Produit' => 'nom_produit', 'Quantité' => fn ($c) => (float) $c->qte,
                'Unité' => 'unite_mesure', 'Prix unitaire' => fn ($c) => (float) $c->prix_unit, 'Total' => fn ($c) => (float) $c->prix_total,
            ])
            ->rendre('Commandes/Index', 'commandes', fn () => ['devise' => Devise::parDefaut(Tenant::current())]);
    }

    public function create()
    {
        $produits = \Modules\Stock\Models\Produit::all(['id', 'id_prod', 'designation_prod', 'prix_unitaire', 'unite_mesure']);

        return Inertia::render('Commandes/Create', [
            'produits' => $produits
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'num_cmd' => ['required', 'string', Tenant::unique('commandes', 'num_cmd')],
            'date_creation' => 'required|date',
            'num_produit' => 'required|string',
            'nom_produit' => 'required|string',
            'prix_unit' => 'required|numeric|min:0',
            'qte' => 'required|integer|min:1',
            'unite_mesure' => 'required|string',
        ]);

        $this->stockService->createCommande($this->avecTotal($validated));

        return redirect()->route('commandes.index')->with('success', 'Commande créée avec succès.');
    }

    public function edit(\Modules\Stock\Models\Commande $commande)
    {
        $produits = \Modules\Stock\Models\Produit::all(['id', 'id_prod', 'designation_prod', 'prix_unitaire', 'unite_mesure']);

        return Inertia::render('Commandes/Edit', [
            'commande' => $commande,
            'produits' => $produits
        ]);
    }

    public function update(Request $request, \Modules\Stock\Models\Commande $commande)
    {
        $validated = $request->validate([
            'num_cmd' => ['required', 'string', Tenant::unique('commandes', 'num_cmd')->ignore($commande)],
            'date_creation' => 'required|date',
            'num_produit' => 'required|string',
            'nom_produit' => 'required|string',
            'prix_unit' => 'required|numeric|min:0',
            'qte' => 'required|integer|min:1',
            'unite_mesure' => 'required|string',
        ]);

        $this->stockService->updateCommande($commande, $this->avecTotal($validated));

        return redirect()->route('commandes.index')->with('success', 'Commande mise à jour avec succès.');
    }

    public function destroy(\Modules\Stock\Models\Commande $commande)
    {
        $this->stockService->deleteCommande($commande);
        return redirect()->route('commandes.index')->with('success', 'Commande supprimée avec succès.');
    }

    /** Le total est toujours calculé par le serveur. */
    private function avecTotal(array $data): array
    {
        return [...$data, 'prix_total' => (string) round($data['prix_unit'] * $data['qte'], 2)];
    }
}
