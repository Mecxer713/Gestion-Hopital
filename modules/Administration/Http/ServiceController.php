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
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class ServiceController extends Controller
{
    public function index()
    {
        return Inertia::render('Services/Index', [
            'services' => Service::with('personnel:id,name', 'responsable:id,name')->orderBy('nom')->get(),
            'personnel' => User::where('proprietaite_id', Tenant::id())->orderBy('name')->get(['id', 'name']),
            'types' => Service::TYPES,
        ]);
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
            'nom' => ['required', 'string', 'max:120', Tenant::unique('services', 'nom')->whereNull('deleted_at')->ignore($service)],
            'type' => ['required', Rule::in(Service::TYPES)],
            'responsable_id' => ['nullable', 'integer', Tenant::exists('users', 'id', false)],
            'actif' => 'boolean',
            'personnel' => 'array',
            'personnel.*' => ['integer', Tenant::exists('users', 'id', false)],
        ]);
    }
}
