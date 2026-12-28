<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Hospitalisation\Http;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Support\Devise;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Unique;
use Inertia\Inertia;
use Modules\Hospitalisation\Models\Chambre;
use Modules\Hospitalisation\Models\Hebergement;

class ChambreController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $chambres = Chambre::with('service:id,nom')->latest()->paginate(10);
        return Inertia::render('Chambres/Index', [
            'chambres' => $chambres,
            'devise' => $this->devise(),
        ]);
    }

    public function create()
    {
        return Inertia::render('Chambres/Create', ['devise' => $this->devise(), 'services' => Service::choix()]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'localisation' => 'required|string',
            'numero' => ['required', 'integer', $this->numeroUnique()],
            'capacite' => 'required|integer|min:1',
            'etat' => 'boolean',
            'prix_journalier' => 'nullable|numeric|min:0|max:9999999',
            'service_id' => ['nullable', 'integer', Tenant::exists('services')],
        ]);

        Chambre::create($validated);

        return redirect()->route('chambres.index')->with('success', 'Chambre créée avec succès.');
    }

    public function edit(Chambre $chambre)
    {
        return Inertia::render('Chambres/Edit', [
            'chambre' => $chambre,
            'services' => Service::choix(),
            'devise' => $this->devise(),
        ]);
    }

    public function update(Request $request, Chambre $chambre)
    {
        $validated = $request->validate([
            'localisation' => 'required|string',
            'numero' => ['required', 'integer', $this->numeroUnique()->ignore($chambre)],
            'capacite' => 'required|integer|min:1',
            'etat' => 'boolean',
            'prix_journalier' => 'nullable|numeric|min:0|max:9999999',
            'service_id' => ['nullable', 'integer', Tenant::exists('services')],
        ]);

        $chambre->update($validated);

        return redirect()->route('chambres.index')->with('success', 'Chambre mise à jour avec succès.');
    }

    public function destroy(Chambre $chambre)
    {
        if (Hebergement::enCours()->where('chambre_id', $chambre->id)->exists()) {
            return redirect()->route('chambres.index')->with('error', 'Cette chambre accueille encore des patients.');
        }

        $chambre->delete();
        return redirect()->route('chambres.index')->with('success', 'Chambre supprimée avec succès.');
    }

    private function devise(): string
    {
        return Devise::parDefaut(Tenant::current());
    }

    /** Deux hôpitaux peuvent avoir le même numéro de chambre. */
    private function numeroUnique(): Unique
    {
        return Tenant::unique('chambres', 'numero')->withoutTrashed();
    }
}
