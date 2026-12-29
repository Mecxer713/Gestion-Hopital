<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Stock\Http;

use App\Http\Controllers\Controller;
use App\Support\Tableau;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Modules\Stock\Models\Fournisseur;

class FournisseurController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return Tableau::de(Fournisseur::latest()->latest('id'), 'FOURNISSEURS')
            ->chercher('Nom, téléphone ou adresse', 'nom_four', 'telephone', 'adresse')
            ->dates('dateCreation', 'Enregistré')
            ->excel('fournisseurs', ['Fournisseur' => 'nom_four', 'Téléphone' => 'telephone', 'Adresse' => 'adresse', 'Enregistré le' => 'dateCreation'])
            ->importer('fournisseurs')
            ->rendre('Fournisseurs/Index', 'fournisseurs');
    }

    public function create()
    {
        return Inertia::render('Fournisseurs/Create');
    }

    /** Aussi appliquées à l'import Excel. */
    public static function regles(): array
    {
        return ['dateCreation' => 'required|date', 'nom_four' => 'required|string|max:255', 'adresse' => 'required|string|max:255', 'telephone' => 'required|string|max:255'];
    }

    public function store(Request $request)
    {
        $validated = $request->validate(self::regles());

        Fournisseur::create($validated);

        return redirect()->route('fournisseurs.index')->with('success', 'Fournisseur créé avec succès.');
    }

    public function edit(Fournisseur $fournisseur)
    {
        return Inertia::render('Fournisseurs/Edit', [
            'fournisseur' => $fournisseur
        ]);
    }

    public function update(Request $request, Fournisseur $fournisseur)
    {
        $validated = $request->validate([
            'dateCreation' => 'required|date',
            'nom_four' => 'required|string',
            'adresse' => 'required|string',
            'telephone' => 'required|string',
        ]);

        $fournisseur->update($validated);

        return redirect()->route('fournisseurs.index')->with('success', 'Fournisseur mis à jour avec succès.');
    }

    public function destroy(Fournisseur $fournisseur)
    {
        $fournisseur->delete();
        return redirect()->route('fournisseurs.index')->with('success', 'Fournisseur supprimé avec succès.');
    }
}
