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
use App\Support\Tableau;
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
        return Tableau::de(Chambre::with('service:id,nom')->latest()->latest('id'), 'CHAMBRES')
            ->chercher('Numéro ou pavillon', 'numero', 'localisation')
            ->choix('service', 'Service', Service::choix(), 'service_id')
            ->choix('etat', 'Statut', ['libre' => 'Disponible', 'occupee' => 'Occupée'], fn ($q, $etat) => $q->where('etat', $etat === 'occupee'))
            ->excel('chambres', [
                'Numéro' => 'numero', 'Localisation' => 'localisation', 'Service' => 'service.nom', 'Lits' => fn ($c) => (int) $c->capacite,
                'Prix par jour' => fn ($c) => $c->prix_journalier === null ? null : (float) $c->prix_journalier, 'Statut' => fn ($c) => $c->etat ? 'Occupée' : 'Disponible',
            ])
            ->importer('chambres')
            ->rendre('Chambres/Index', 'chambres', fn () => ['devise' => $this->devise()]);
    }

    public function create()
    {
        return Inertia::render('Chambres/Create', ['devise' => $this->devise(), 'services' => Service::choix()]);
    }

    /** Aussi appliquées à l'import Excel. */
    public static function regles(): array
    {
        return [
            'localisation' => 'required|string',
            'numero' => ['required', 'integer', self::numeroUnique()],
            'capacite' => 'required|integer|min:1',
            'etat' => 'boolean',
            'prix_journalier' => 'nullable|numeric|min:0|max:9999999',
            'service_id' => ['nullable', 'integer', Tenant::exists('services')],
        ];
    }

    public function store(Request $request)
    {
        Chambre::create($request->validate(self::regles()));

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
            'numero' => ['required', 'integer', self::numeroUnique()->ignore($chambre)],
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
    private static function numeroUnique(): Unique
    {
        return Tenant::unique('chambres', 'numero')->withoutTrashed();
    }
}
