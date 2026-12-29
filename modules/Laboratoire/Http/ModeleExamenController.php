<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Laboratoire\Http;

use App\Http\Controllers\Controller;
use App\Support\Listes;
use App\Support\Tableau;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Laboratoire\Models\ModeleExamen;

class ModeleExamenController extends Controller
{
    public function index()
    {
        return Tableau::de(ModeleExamen::with('parametres')->orderBy('nom'), 'MODELES_LABO')
            ->chercher('Modèle ou paramètre', 'nom', 'parametres.parametre')
            ->choix('type', 'Type', Listes::toutes('laboratoire.types'), 'type_examen')
            ->excel('modeles-examens', ['Modèle' => 'nom', 'Type' => 'type_examen', 'Paramètres' => fn ($m) => $m->parametres->map(fn ($p) => trim("{$p->parametre} ({$p->unite})", ' ()'))->join(', ')])
            ->importer('modeles-examen')
            ->rendre('Labo/Modeles', 'modeles', fn () => ['types' => Listes::valeurs('laboratoire.types')], 20);
    }

    public function store(Request $request)
    {
        $this->enregistrer(new ModeleExamen, $this->valider($request));

        return redirect()->back()->with('success', 'Modèle ajouté.');
    }

    /** Les examens déjà saisis gardent leurs propres valeurs de référence. */
    public function update(Request $request, ModeleExamen $modele)
    {
        $this->enregistrer($modele, $this->valider($request, $modele));

        return redirect()->back()->with('success', 'Modèle modifié.');
    }

    public function destroy(ModeleExamen $modele)
    {
        $modele->delete();

        return redirect()->back()->with('success', 'Modèle supprimé.');
    }

    private function enregistrer(ModeleExamen $modele, array $data): void
    {
        DB::transaction(function () use ($modele, $data) {
            $modele->fill(['nom' => $data['nom'], 'type_examen' => $data['type_examen']])->save();
            $modele->parametres()->delete();
            $modele->parametres()->createMany($data['parametres']);
        });
    }

    private function valider(Request $request, ?ModeleExamen $modele = null): array
    {
        return $request->validate([
            'nom' => ['required', 'string', 'max:255', Tenant::unique('modeles_examen', 'nom')->withoutTrashed()->ignore($modele)],
            'type_examen' => ['required', Listes::regle('laboratoire.types', $modele?->type_examen)],
            'parametres' => 'required|array|min:1|max:100',
            'parametres.*.parametre' => 'required|string|max:255',
            'parametres.*.unite' => 'nullable|string|max:255',
            'parametres.*.valeur_min' => 'nullable|numeric|between:-999999999,999999999',
            'parametres.*.valeur_max' => 'nullable|numeric|between:-999999999,999999999|gte:parametres.*.valeur_min',
            'parametres.*.valeur_reference' => 'nullable|string|max:255',
        ], [], [
            'parametres.*.parametre' => 'paramètre', 'parametres.*.valeur_min' => 'minimum', 'parametres.*.valeur_max' => 'maximum',
        ]);
    }
}
