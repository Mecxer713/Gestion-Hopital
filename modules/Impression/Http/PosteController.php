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
use Illuminate\Support\Facades\Cookie;
use Inertia\Inertia;
use Modules\Impression\Models\Poste;

class PosteController extends Controller
{
    /** Dit à ce navigateur sur quel ordinateur il se trouve. */
    public function choisir()
    {
        return Inertia::render('Imprimantes/MonPoste', ['postes' => Poste::orderBy('nom')->get()->map(fn ($p) => ['value' => $p->id, 'label' => $p->nom]), 'actuel' => Poste::actuel()?->id]);
    }

    public function definir(Request $request)
    {
        $poste = $request->validate(['poste_id' => ['nullable', 'integer', Tenant::exists('postes', 'id', false)]])['poste_id'] ?? null;
        Cookie::queue($poste ? Cookie::forever(Poste::COOKIE, (string) $poste) : Cookie::forget(Poste::COOKIE));

        return redirect()->back()->with('success', $poste ? 'Ce navigateur imprime maintenant depuis ce poste.' : 'Aucun poste choisi : les réglages généraux s\'appliquent.');
    }

    public function store(Request $request)
    {
        Poste::create($this->valider($request));

        return redirect()->back()->with('success', 'Poste ajouté.');
    }

    public function update(Request $request, Poste $poste)
    {
        $poste->update($this->valider($request, $poste));

        return redirect()->back()->with('success', 'Poste modifié.');
    }

    public function destroy(Poste $poste)
    {
        $poste->delete();

        return redirect()->back()->with('success', 'Poste retiré, avec ses affectations.');
    }

    private function valider(Request $request, ?Poste $poste = null): array
    {
        return $request->validate([
            'nom' => ['required', 'string', 'max:100', Tenant::unique('postes', 'nom')->ignore($poste)],
            'service_id' => ['nullable', 'integer', Tenant::exists('services')],
        ]);
    }
}
