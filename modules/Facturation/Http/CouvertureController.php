<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Facturation\Http;

use App\Http\Controllers\Controller;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Modules\Facturation\Models\Couverture;
use Modules\Facturation\Services\PayeurService;
use Modules\Patients\Models\Entreprise;
use Modules\Patients\Models\Patient;

class CouvertureController extends Controller
{
    public function index(Patient $patient, PayeurService $payeurs)
    {
        return Inertia::render('Couvertures/Index', [
            'patient' => $patient->only(['id', 'nom_pat', 'num_dossier']),
            'couvertures' => Couverture::with('entreprise:id,nom_entrep,type')->where('patient_id', $patient->id)->orderBy('ordre')->get(),
            'payeurs' => Entreprise::where('actif', true)->orderBy('nom_entrep')->get(['id', 'nom_entrep', 'type', 'taux_prise_en_charge']),
            'appliques' => $payeurs->pour($patient),
        ]);
    }

    public function store(Request $request, Patient $patient)
    {
        Couverture::create([...$this->valider($request), 'patient_id' => $patient->id]);

        return redirect()->back()->with('success', 'Couverture ajoutée.');
    }

    /** Les factures déjà établies gardent leur répartition. */
    public function update(Request $request, Couverture $couverture)
    {
        $couverture->update($this->valider($request));

        return redirect()->back()->with('success', 'Couverture modifiée.');
    }

    public function destroy(Couverture $couverture)
    {
        $couverture->delete();

        return redirect()->back()->with('success', 'Couverture retirée.');
    }

    private function valider(Request $request): array
    {
        return $request->validate([
            'entreprise_id' => ['required', 'integer', Tenant::exists('entreprises')],
            'num_affilie' => 'nullable|string|max:60',
            'taux' => 'nullable|numeric|min:0|max:100',
            'ordre' => 'required|integer|min:1|max:9',
            'debut' => 'nullable|date',
            'fin' => 'nullable|date|after_or_equal:debut',
        ], [], ['entreprise_id' => 'payeur']);
    }
}
