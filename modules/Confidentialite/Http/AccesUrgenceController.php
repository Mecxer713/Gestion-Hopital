<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Confidentialite\Http;

use App\Droits\Droits;
use App\Http\Controllers\Controller;
use App\Notifications\Avis;
use App\Support\Tableau;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Modules\Confidentialite\Models\AccesUrgence;
use Modules\Confidentialite\Services\JournalAcces;
use Modules\Patients\Models\Patient;

class AccesUrgenceController extends Controller
{
    /** Contrôle a posteriori par la direction médicale. */
    public function index()
    {
        return Tableau::de(AccesUrgence::with('patient:id,nom_pat,num_dossier', 'user:id,name')->latest('id'), 'BRIS_DE_GLACE')
            ->chercher('Personne, patient ou motif', 'user.name', 'patient.nom_pat', 'patient.num_dossier', 'motif')
            ->dates('created_at', 'Ouvert')
            ->excel('acces-urgence', [
                'Ouvert le' => 'created_at', 'Par' => 'user.name', 'Dossier' => 'patient.num_dossier', 'Patient' => 'patient.nom_pat', 'Motif' => 'motif', 'Jusqu\'au' => 'expire_le', 'Adresse IP' => 'ip',
            ])
            ->rendre('Confidentialite/AccesUrgence', 'acces', par: 30);
    }

    public function create(Request $request, Patient $patient)
    {
        return Inertia::render('Confidentialite/BrisDeGlace', [
            'patient' => $patient->only(['id', 'nom_pat', 'num_dossier']),
            'heures' => AccesUrgence::HEURES,
            'ouvert' => AccesUrgence::ouvert($request->user(), $patient),
        ]);
    }

    public function store(Request $request, Patient $patient, JournalAcces $journal)
    {
        $data = $request->validate(['motif' => 'required|string|min:10|max:500']);
        $user = $request->user();
        AccesUrgence::create([...$data, 'patient_id' => $patient->id, 'user_id' => $user->id, 'ip' => $request->ip(), 'expire_le' => now()->addHours(AccesUrgence::HEURES)]);
        $journal->noter($patient, 'Accès d\'urgence', 'Dossier', $user->name, $user, $request->ip());
        Avis::envoyer(app(Droits::class)->personnes('BRIS_DE_GLACE:READ')->reject(fn ($u) => $u->is($user)), 'Accès d\'urgence à un dossier',
            "{$user->name} a ouvert le dossier {$patient->num_dossier} hors de son service.", route('acces-urgence.index', absolute: false), true);

        return redirect()->route('patients.show', $patient)->with('success', 'Accès ouvert pour '.AccesUrgence::HEURES.' heures. Recommencez votre saisie.');
    }
}
