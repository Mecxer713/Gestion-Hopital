<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Stock\Http;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Modules\Stock\Models\Commande;
use Modules\Stock\Models\Reception;
use Modules\Stock\Services\StockService;

class ReceptionController extends Controller
{
    public function __construct(private StockService $stock) {}

    public function index()
    {
        return Inertia::render('Receptions/Index', [
            'receptions' => Reception::latest()->paginate(10),
        ]);
    }

    public function create()
    {
        return Inertia::render('Receptions/Create', ['commandes' => $this->commandes()]);
    }

    public function store(Request $request)
    {
        $enStock = $this->stock->creerReception($this->valider($request));

        return $this->retour($enStock, 'Réception enregistrée et stock mis à jour.');
    }

    public function edit(Reception $reception)
    {
        return Inertia::render('Receptions/Edit', [
            'reception' => $reception,
            'commandes' => $this->commandes(),
        ]);
    }

    public function update(Request $request, Reception $reception)
    {
        $enStock = $this->stock->modifierReception($reception, $this->valider($request));

        return $this->retour($enStock, 'Réception mise à jour.');
    }

    public function destroy(Reception $reception)
    {
        $this->stock->supprimerReception($reception);

        return redirect()->route('receptions.index')->with('success', 'Réception annulée et stock déduit.');
    }

    private function retour(bool $enStock, string $message)
    {
        return redirect()->route('receptions.index')->with(
            $enStock ? 'success' : 'warning',
            $enStock ? $message : 'Réception enregistrée, mais ce produit est absent de la pharmacie : le stock n\'a pas changé.'
        );
    }

    private function commandes()
    {
        return Commande::latest()->get(['id', 'num_cmd', 'num_produit', 'nom_produit', 'qte', 'unite_mesure', 'prix_unit', 'prix_total']);
    }

    private function valider(Request $request): array
    {
        return $request->validate([
            'num_reception'   => 'required|integer',
            'num_produit'     => 'required|string',
            'nom_produit'     => 'required|string',
            'qte_commande'    => 'required|numeric|min:0',
            'qte_receptionne' => 'required|integer|min:0',
            'unite_mesure'    => 'required|string',
            'prix_total'      => 'required|numeric|min:0',
            'numero_lot'      => 'nullable|string|max:255',
            'date_peremption' => 'nullable|date',
        ]);
    }
}
