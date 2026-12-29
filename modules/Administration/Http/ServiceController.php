<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Administration\Http;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Models\User;
use App\Support\Listes;
use App\Support\Tableau;
use App\Support\Tenant;
use Illuminate\Http\Request;

class ServiceController extends Controller
{
    public function index()
    {
        return Tableau::de(Service::with('personnel:id,name', 'responsable:id,name')->orderBy('nom'), 'SERVICES')
            ->chercher('Service ou responsable', 'nom', 'responsable.name')
            ->choix('type', 'Type', Listes::toutes('administration.services'))
            ->excel('services', [
                'Service' => 'nom', 'Type' => 'type', 'Responsable' => 'responsable.name', 'Personnel' => fn ($s) => $s->personnel->pluck('name')->join(', '), 'Ouvert' => fn ($s) => (bool) $s->actif,
            ])
            ->importer('services')
            ->rendre('Services/Index', 'services', fn () => [
                'personnel' => User::where('proprietaite_id', Tenant::id())->orderBy('name')->get(['id', 'name']),
                'types' => Listes::valeurs('administration.services'),
            ], 20);
    }

    public function store(Request $request)
    {
        $data = $this->valider($request);
        Service::create(collect($data)->except('personnel')->all())->personnel()->sync($data['personnel'] ?? []);

        return redirect()->back()->with('success', 'Service créé.');
    }

    public function update(Request $request, Service $service)
    {
        $data = $this->valider($request, $service);
        $service->update(collect($data)->except('personnel')->all());
        $change = $service->personnel()->sync($data['personnel'] ?? []);
        if (array_filter($change)) {
            // Le service d'une personne décide des dossiers qu'elle modifie : le changement se trace.
            activity()->performedOn($service)->withProperties($change)->log("Personnel du service {$service->nom} modifié");
        }

        return redirect()->back()->with('success', 'Service mis à jour.');
    }

    public function destroy(Service $service)
    {
        $service->personnel()->detach();
        $service->delete();

        return redirect()->back()->with('success', 'Service supprimé.');
    }

    private function valider(Request $request, ?Service $service = null): array
    {
        return $request->validate([
            ...self::regles($service),
            'responsable_id' => ['nullable', 'integer', Tenant::exists('users', 'id', false)],
            'personnel' => 'array',
            'personnel.*' => ['integer', Tenant::exists('users', 'id', false)],
        ]);
    }

    /** Aussi appliquées à l'import Excel. */
    public static function regles(?Service $service = null): array
    {
        return [
            'nom' => ['required', 'string', 'max:120', Tenant::unique('services', 'nom')->whereNull('deleted_at')->ignore($service)],
            'type' => ['required', Listes::regle('administration.services', $service?->type)],
            'actif' => 'boolean',
        ];
    }
}
