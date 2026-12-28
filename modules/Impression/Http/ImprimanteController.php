<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Impression\Http;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Modules\Extensions;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Modules\Impression\Models\Affectation;
use Modules\Impression\Models\Impression;
use Modules\Impression\Models\Imprimante;
use Modules\Impression\Models\Poste;
use Modules\Impression\Services\EtiquetteService;
use Modules\Impression\Services\Reseau;

class ImprimanteController extends Controller
{
    public function index(EtiquetteService $etiquettes)
    {
        return Inertia::render('Imprimantes/Index', [
            'imprimantes' => Imprimante::orderBy('nom')->get(),
            'postes' => Poste::with('service:id,nom')->orderBy('nom')->get(),
            'affectations' => Affectation::orderBy('id')->get(['id', 'imprimante_id', 'poste_id', 'module', 'objet']),
            'objets' => $this->objets($etiquettes),
            'modes' => Imprimante::MODES,
            'services' => Service::choix(),
            'reseau' => (bool) config('impression.reseau'),
            'journal' => Impression::with('user:id,name', 'imprimante:id,nom')->latest('id')->limit(30)->get(),
        ]);
    }

    public function store(Request $request)
    {
        Imprimante::create($this->valider($request));

        return redirect()->back()->with('success', 'Imprimante ajoutée.');
    }

    public function update(Request $request, Imprimante $imprimante)
    {
        $imprimante->update($this->valider($request, $imprimante));

        return redirect()->back()->with('success', 'Imprimante modifiée.');
    }

    public function destroy(Imprimante $imprimante)
    {
        $imprimante->delete();

        return redirect()->back()->with('success', 'Imprimante retirée, avec ses affectations.');
    }

    /** Remplace toutes les règles : poste, module ou document vers une imprimante. */
    public function affecter(Request $request, EtiquetteService $etiquettes)
    {
        $objets = collect($this->objets($etiquettes));
        $data = $request->validate([
            'affectations' => 'present|array|max:300',
            'affectations.*.imprimante_id' => ['required', 'integer', Tenant::exists('imprimantes', 'id', false)],
            'affectations.*.poste_id' => ['nullable', 'integer', Tenant::exists('postes', 'id', false)],
            'affectations.*.module' => ['nullable', Rule::in($objets->pluck('module'))],
            'affectations.*.objet' => ['nullable', Rule::in($objets->pluck('cle'))],
        ], [], ['affectations.*.imprimante_id' => 'imprimante']);
        DB::transaction(function () use ($data, $objets) {
            Affectation::query()->delete();
            foreach ($data['affectations'] as $a) {
                // Un document précis fixe aussi son module.
                Affectation::create([...$a, 'module' => $objets->firstWhere('cle', $a['objet'] ?? '')['module'] ?? $a['module'] ?? null]);
            }
        });

        return redirect()->back()->with('success', 'Affectations enregistrées.');
    }

    public function essai(Imprimante $imprimante, Reseau $reseau)
    {
        $reseau->envoyer($imprimante, $imprimante->mode === 'zpl' ? '^XA^CI28^FO30,30^A0N,30,30^FDEssai FAVORIX HEALTH^FS^XZ' : \Barryvdh\DomPDF\Facade\Pdf::loadHTML('<h1>Essai FAVORIX HEALTH</h1>')->output());

        return redirect()->back()->with('success', "Essai envoyé à {$imprimante->nom}.");
    }

    /** Tout ce qui s'imprime, rangé par module. */
    private function objets(EtiquetteService $etiquettes): array
    {
        $ligne = fn (string $genre) => fn (array $t, string $cle) => ['cle' => "{$genre}:{$cle}", 'titre' => ($genre === 'etiquette' ? 'Étiquette : ' : '').$t['titre'], 'module' => $t['module']];

        return [...$etiquettes->types()->map($ligne('etiquette'))->values(), ...collect(Extensions::appeler('documents'))->map($ligne('document'))->values()];
    }

    private function valider(Request $request, ?Imprimante $imprimante = null): array
    {
        return $request->validate([
            'nom' => ['required', 'string', 'max:100', Tenant::unique('imprimantes', 'nom')->ignore($imprimante)],
            'mode' => ['required', Rule::in(array_keys(Imprimante::MODES))],
            'adresse' => ['nullable', 'required_unless:mode,navigateur', fn ($champ, $valeur, $refuser) => Reseau::locale($valeur) || $refuser('Indiquez l\'adresse de l\'imprimante sur le réseau de l\'hôpital, par exemple 192.168.1.50.')],
            'port' => 'required|integer|between:9100,9109',
            'resolution' => ['required', Rule::in([203, 300, 600])],
            'emplacement' => 'nullable|string|max:255',
            'actif' => 'required|boolean',
        ]);
    }
}
