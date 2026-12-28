<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Assurances\Http;

use App\Http\Controllers\Controller;
use App\Support\Devise;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Modules\Assurances\Models\PriseEnCharge;
use Modules\Assurances\Models\VerificationDroits;
use Modules\Facturation\Models\Couverture;
use Modules\Facturation\Services\PayeurService;
use Modules\Patients\Models\Entreprise;
use Modules\Patients\Models\Patient;

class AssuranceController extends Controller
{
    public function patient(Patient $patient, PayeurService $payeurs)
    {
        $couvertures = Couverture::with('entreprise:id,nom_entrep,type,telephone')->where('patient_id', $patient->id)->orderBy('ordre')->get();
        $verifications = VerificationDroits::with('user:id,name')->whereIn('couverture_id', $couvertures->modelKeys())->latest('id')->get()->groupBy('couverture_id');

        return Inertia::render('Assurances/Patient', [
            'patient' => $patient->only(['id', 'nom_pat', 'num_dossier']),
            'couvertures' => $couvertures->map(fn (Couverture $c) => [
                ...$c->only(['id', 'num_affilie', 'taux']), 'fin' => $c->fin?->toDateString(), 'perimee' => (bool) $c->fin?->lt(today()),
                'payeur' => $c->entreprise?->nom_entrep, 'telephone' => $c->entreprise?->telephone, 'verification' => $verifications->get($c->id)?->first(),
            ]),
            'appliques' => $payeurs->pour($patient),
            'accords' => PriseEnCharge::with('entreprise:id,nom_entrep')->where('patient_id', $patient->id)->latest('id')->get(),
            'payeurs' => Entreprise::where('actif', true)->orderBy('nom_entrep')->get()->map(fn ($e) => ['value' => $e->id, 'label' => $e->nom_entrep]),
            'devises' => Devise::autorisees(Tenant::current()),
            'devise' => Devise::parDefaut(Tenant::current()),
        ]);
    }

    public function verifier(Request $request, Couverture $couverture)
    {
        $data = $request->validate([
            'statut' => ['required', Rule::in([VerificationDroits::OUVERTS, VerificationDroits::FERMES])],
            'reference' => 'nullable|string|max:100',
            'note' => 'nullable|string|max:500',
        ]);
        VerificationDroits::create([...$data, 'proprietaite_id' => $couverture->proprietaite_id, 'couverture_id' => $couverture->id, 'user_id' => $request->user()->id]);

        return redirect()->back()->with('success', $data['statut'] === VerificationDroits::FERMES ? 'Droits fermés : ce payeur ne prendra plus rien en charge sur les prochaines factures.' : 'Droits confirmés.');
    }

    public function demander(Request $request, Patient $patient)
    {
        $data = $request->validate([
            'entreprise_id' => ['required', 'integer', Tenant::exists('entreprises')],
            'objet' => 'required|string|max:500',
            'montant_demande' => 'nullable|numeric|min:0|max:999999999999',
            'devise' => ['required', Rule::in(Devise::autorisees(Tenant::current()))],
        ], [], ['entreprise_id' => 'payeur', 'montant_demande' => 'montant']);
        PriseEnCharge::create([...$data, 'patient_id' => $patient->id, 'user_id' => $request->user()->id, 'statut' => PriseEnCharge::DEMANDE]);

        return redirect()->back()->with('success', 'Demande d\'accord enregistrée.');
    }

    public function repondre(Request $request, PriseEnCharge $priseEnCharge)
    {
        if ($priseEnCharge->statut !== PriseEnCharge::DEMANDE) {
            throw ValidationException::withMessages(['accord' => 'La réponse à cette demande est déjà enregistrée.']);
        }
        $priseEnCharge->update($request->validate([
            'statut' => ['required', Rule::in([PriseEnCharge::ACCORDE, PriseEnCharge::REFUSE])],
            'montant_accorde' => 'nullable|numeric|min:0|max:999999999999',
            'reference' => 'nullable|required_if:statut,'.PriseEnCharge::ACCORDE.'|string|max:100',
            'expire_le' => 'nullable|date',
            'reponse' => 'nullable|string|max:500',
        ], [], ['reference' => 'numéro d\'accord', 'expire_le' => 'fin de validité']));

        return redirect()->back()->with('success', 'Réponse enregistrée.');
    }

    public function supprimer(PriseEnCharge $priseEnCharge)
    {
        if ($priseEnCharge->statut !== PriseEnCharge::DEMANDE) {
            throw ValidationException::withMessages(['accord' => 'Une réponse du payeur ne se supprime pas.']);
        }
        $priseEnCharge->delete();

        return redirect()->back()->with('success', 'Demande supprimée.');
    }
}
