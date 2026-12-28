<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Bloc\Http;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Modules\Bloc\Models\SalleBloc;

class SalleBlocController extends Controller
{
    public function index()
    {
        return Inertia::render('Bloc/Salles', ['salles' => SalleBloc::with('service:id,nom')->orderBy('nom')->get(), 'services' => Service::choix()]);
    }

    public function store(Request $request)
    {
        SalleBloc::create($this->valider($request));

        return redirect()->back()->with('success', 'Salle ajoutée.');
    }

    public function update(Request $request, SalleBloc $salle)
    {
        $salle->update($this->valider($request, $salle));

        return redirect()->back()->with('success', 'Salle modifiée.');
    }

    private function valider(Request $request, ?SalleBloc $salle = null): array
    {
        return $request->validate([
            'nom' => ['required', 'string', 'max:80', $salle ? Tenant::unique('salles_bloc', 'nom')->ignore($salle) : Tenant::unique('salles_bloc', 'nom')],
            'service_id' => ['nullable', 'integer', Tenant::exists('services')],
            'actif' => 'required|boolean',
        ]);
    }
}
