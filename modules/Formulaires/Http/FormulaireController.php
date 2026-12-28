<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Formulaires\Http;

use App\Http\Controllers\Controller;
use App\Support\ChampsLibres;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Modules\Formulaires\Models\Formulaire;
use Modules\Formulaires\Services\ModelesStandard;

class FormulaireController extends Controller
{
    public function __construct(private ModelesStandard $standards) {}

    public function index()
    {
        if ($hopital = Tenant::id()) {
            $this->standards->installer($hopital);
        }
        $origine = $this->standards->tous();

        return Inertia::render('Formulaires/Index', [
            'formulaires' => Formulaire::orderByRaw('case when cle = ? then 0 when cle is null then 2 else 1 end', [Formulaire::DOSSIER])->orderBy('titre')->get()->map(fn (Formulaire $f) => [
                ...$f->only(['id', 'titre', 'description', 'clinique', 'actif', 'cle']), 'questions' => collect($f->champs)->where('type', '!=', 'section')->count(),
                'origine' => $f->cle === null ? 'Créée ici' : ($f->champs === ($origine[$f->cle]['champs'] ?? null) ? 'Standard' : 'Standard adaptée'),
            ]),
        ]);
    }

    public function create()
    {
        return Inertia::render('Formulaires/Editer', ['formulaire' => null, 'types' => ChampsLibres::TYPES]);
    }

    public function store(Request $request)
    {
        Formulaire::create($this->valider($request));

        return redirect()->route('formulaires.index')->with('success', 'Fiche créée. Elle est disponible dans chaque dossier patient.');
    }

    public function edit(Formulaire $formulaire)
    {
        return Inertia::render('Formulaires/Editer', ['formulaire' => $formulaire, 'types' => ChampsLibres::TYPES]);
    }

    /** Les fiches déjà remplies gardent leurs questions. */
    public function update(Request $request, Formulaire $formulaire)
    {
        $formulaire->update($this->valider($request));

        return redirect()->route('formulaires.index')->with('success', 'Fiche enregistrée.');
    }

    public function retablir(Formulaire $formulaire)
    {
        $formulaire->update($this->standards->tous()[$formulaire->cle] ?? abort(404));

        return redirect()->route('formulaires.index')->with('success', 'La fiche standard est rétablie.');
    }

    public function destroy(Formulaire $formulaire)
    {
        if ($formulaire->cle !== null) {
            return redirect()->back()->with('error', 'Une fiche standard ne se supprime pas. Désactivez-la.');
        }
        $formulaire->delete();

        return redirect()->back()->with('success', 'Fiche supprimée. Les fiches déjà remplies sont conservées.');
    }

    private function valider(Request $request): array
    {
        $data = $request->validate([
            'titre' => 'required|string|max:150', 'description' => 'nullable|string|max:500', 'clinique' => 'required|boolean', 'actif' => 'required|boolean',
            ...ChampsLibres::reglesDefinition(),
        ], [], ChampsLibres::nomsDefinition());

        return [...$data, 'champs' => ChampsLibres::normaliser($data['champs'])];
    }
}
