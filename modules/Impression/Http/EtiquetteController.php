<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Impression\Http;

use App\Http\Controllers\Controller;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Modules\Impression\Models\ModeleEtiquette;
use Modules\Impression\Services\EtiquetteService;

/** Modèles d'étiquettes de l'hôpital. */
class EtiquetteController extends Controller
{
    public function __construct(private EtiquetteService $etiquettes) {}

    public function index()
    {
        $modeles = ModeleEtiquette::orderByDesc('defaut')->orderBy('nom')->get()->groupBy('type');

        return Inertia::render('Etiquettes/Index', [
            'types' => $this->etiquettes->types()->map(fn (array $t, string $cle) => [
                'cle' => $cle, 'titre' => $t['titre'], 'module' => $t['module'], 'taille' => "{$t['largeur']} x {$t['hauteur']} mm",
                'modeles' => $modeles->get($cle, collect())->map(fn ($m) => $m->only(['id', 'nom', 'largeur', 'hauteur', 'defaut']))->values(),
            ])->values(),
        ]);
    }

    /** Part du modèle fourni, que l'hôpital modifie ensuite. */
    public function store(Request $request)
    {
        $type = $request->validate(['type' => ['required', Rule::in($this->etiquettes->types()->keys())]])['type'];
        $modele = $this->etiquettes->standard($type);
        $existants = ModeleEtiquette::where('type', $type)->pluck('nom');
        for ($nom = $modele->nom, $i = 2; $existants->contains($nom); $i++) {
            $nom = "{$modele->nom} {$i}";
        }
        $modele->fill(['nom' => $nom, 'defaut' => $existants->isEmpty()])->save();

        return redirect()->route('etiquettes.edit', $modele);
    }

    public function edit(ModeleEtiquette $etiquette)
    {
        $type = $this->etiquettes->type($etiquette->type);

        return Inertia::render('Etiquettes/Editer', [
            'modele' => $etiquette, 'titre' => $type['titre'], 'champs' => $type['champs'], 'exemple' => $type['exemple'], 'elements' => ModeleEtiquette::ELEMENTS,
            'logo' => $this->etiquettes->logo(), 'standard' => $type['elements'],
        ]);
    }

    public function update(Request $request, ModeleEtiquette $etiquette)
    {
        $data = $request->validate([
            'nom' => ['required', 'string', 'max:100', Tenant::unique('modeles_etiquettes', 'nom')->where('type', $etiquette->type)->ignore($etiquette)],
            'largeur' => 'required|numeric|between:10,300',
            'hauteur' => 'required|numeric|between:8,300',
            'copies' => 'required|integer|between:1,50',
            'defaut' => 'required|boolean',
            'elements' => 'required|array|min:1|max:40',
            'elements.*.type' => ['required', Rule::in(array_keys(ModeleEtiquette::ELEMENTS))],
            'elements.*.texte' => 'nullable|string|max:300',
            'elements.*.x' => 'required|numeric|between:0,300', 'elements.*.y' => 'required|numeric|between:0,300',
            'elements.*.largeur' => 'required|numeric|between:0.2,300', 'elements.*.hauteur' => 'required|numeric|between:0.2,300',
            'elements.*.taille' => 'required|numeric|between:4,72',
            'elements.*.gras' => 'boolean',
            'elements.*.aligne' => 'required|in:gauche,centre,droite',
        ], [], ['elements.*.texte' => 'texte', 'elements.*.largeur' => 'largeur', 'elements.*.hauteur' => 'hauteur', 'elements.*.taille' => 'taille']);
        DB::transaction(function () use ($data, $etiquette) {
            if ($data['defaut']) {
                ModeleEtiquette::where('type', $etiquette->type)->whereKeyNot($etiquette->id)->update(['defaut' => false]);
            }
            $etiquette->update($data);
        });

        return redirect()->back()->with('success', 'Étiquette enregistrée.');
    }

    public function destroy(ModeleEtiquette $etiquette)
    {
        $etiquette->delete();

        return redirect()->route('etiquettes.index')->with('success', 'Modèle supprimé.');
    }

    /** Rendu exact, avec des données d'exemple. */
    public function essai(ModeleEtiquette $etiquette)
    {
        $type = $this->etiquettes->type($etiquette->type);

        return view('impression::etiquettes', [
            'modele' => $etiquette, 'etiquettes' => [$this->etiquettes->composer($etiquette, $type['exemple'])], 'copies' => 1, 'logo' => $this->etiquettes->logo(),
            'titre' => $type['titre'], 'modeles' => collect(), 'imprimante' => null, 'envoi' => null,
        ]);
    }
}
