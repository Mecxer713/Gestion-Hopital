<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Portail\Http;

use App\Http\Controllers\Controller;
use App\Services\SmsService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Modules\Patients\Models\Patient;
use Modules\Portail\Models\LienPatient;
use Modules\Portail\Services\PortailService;

/** Côté hôpital : création et suivi des liens. */
class LienController extends Controller
{
    public function __construct(private PortailService $portail) {}

    public function index(Request $request, Patient $patient, SmsService $sms)
    {
        $documents = [];
        foreach ($this->portail->types($request->user()) as $type => $source) {
            foreach ($source->lister($patient->id) as $d) {
                $documents[] = ['value' => "{$type}:{$d['id']}", 'label' => $d['titre']];
            }
        }

        return Inertia::render('Portail/Index', [
            'patient' => $patient->only(['id', 'nom_pat', 'num_dossier', 'tel_pat']),
            'documents' => $documents,
            'liens' => LienPatient::where('patient_id', $patient->id)->latest('id')->limit(100)->get(),
            'accord' => $patient->consent('EnLigne'),
            'sms' => $sms->actif() && $patient->consent('SMS') !== false,
            'jours' => config('portail.jours'),
        ]);
    }

    public function store(Request $request, Patient $patient)
    {
        $data = $request->validate(['document' => ['required', 'regex:/^[a-z]+:\d+$/'], 'sms' => 'boolean']);
        [$type, $id] = explode(':', $data['document']);
        [, $adresse, $envoye] = $this->portail->creer($patient, $type, (int) $id, $data['sms'] ?? false, $request->user());

        return redirect()->back()->with('identifiants', ['lien' => $adresse])
            ->with(...($data['sms'] ?? false) && ! $envoye ? ['warning', 'Le SMS n\'est pas parti. Remettez le lien autrement.'] : ['success', $envoye ? 'Lien envoyé par SMS.' : 'Lien créé.']);
    }

    public function destroy(LienPatient $lien)
    {
        $lien->update(['revoque_le' => now()]);

        return redirect()->back()->with('success', 'Ce lien ne fonctionne plus.');
    }
}
