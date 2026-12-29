<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\SoinsInfirmiers\Http;

use App\Support\Listes;
use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Modules\Extensions;
use App\Support\Acte;
use App\Support\Constantes;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Modules\Patients\Models\Patient;
use Modules\Soins\Models\Ordonnance;
use Modules\SoinsInfirmiers\Models\ReleveConstantes;
use Modules\SoinsInfirmiers\Models\SoinPlanifie;

class SoinController extends Controller
{
    /** Travail de l'équipe : les soins en retard, puis ceux des prochaines heures. */
    public function index(Request $request)
    {
        $service = $request->validate(['service' => 'nullable|integer'])['service'] ?? null;
        // Les patients d'un service viennent du module qui les héberge ou les admet.
        $patients = $service ? collect(Extensions::appeler('service.patients', (int) $service))->flatten()->unique() : null;
        $soins = fn () => SoinPlanifie::with('patient:id,nom_pat,num_dossier', 'faitPar:id,name')->when($patients, fn ($q) => $q->whereIn('patient_id', $patients));

        return Inertia::render('Soins/Index', [
            'a_faire' => $soins()->aFaire()->where('prevu_le', '<', now()->addHours(12))->orderBy('prevu_le')->limit(200)->get()
                ->each(fn (SoinPlanifie $s) => $s->setAttribute('retard', max(0, (int) $s->prevu_le->diffInMinutes(now(), false)))),
            'faits' => $soins()->where('statut', '!=', SoinPlanifie::A_FAIRE)->where('fait_le', '>=', now()->subHours(12))->latest('fait_le')->limit(50)->get(),
            'services' => Service::choix(),
            'service' => $service ? (int) $service : null,
        ]);
    }

    public function show(Patient $patient)
    {
        return Inertia::render('Soins/Patient', [
            'patient' => $patient->only(['id', 'nom_pat', 'num_dossier', 'allergies']),
            'soins' => SoinPlanifie::with('faitPar:id,name')->where('patient_id', $patient->id)->where('prevu_le', '>=', now()->subDays(3))->orderBy('prevu_le')->limit(300)->get(),
            'constantes' => ReleveConstantes::with('user:id,name')->where('patient_id', $patient->id)->latest('pris_le')->limit(30)->get(),
            'mesures' => Constantes::MESURES,
            'types' => Listes::valeurs('soins.types'),
            'prescriptions' => Ordonnance::with('lignes')->where('patient_id', $patient->id)->whereNotNull('valide_le')->latest('datedes')->limit(5)->get()
                ->flatMap(fn (Ordonnance $o) => $o->lignes->map(fn ($l) => ['id' => $l->id, 'libelle' => trim("{$l->medicament} {$l->dose}"), 'consigne' => collect([$l->frequence, $l->duree])->filter()->join(', '), 'ordonnance' => $o->num_ordonnance]))->values(),
        ]);
    }

    /** Planifie un soin, une fois ou à intervalle régulier. */
    public function store(Request $request, Patient $patient)
    {
        $data = $request->validate([
            'type' => ['required', Listes::regle('soins.types')],
            'libelle' => 'required|string|max:255',
            'consigne' => 'nullable|string|max:500',
            'debut' => 'required|date|after:-1 day',
            'toutes_les' => 'nullable|integer|min:1|max:168',
            'nombre' => 'required|integer|min:1|max:60',
            'ordonnance_ligne_id' => 'nullable|integer',
        ], [], ['libelle' => 'soin', 'debut' => 'première heure', 'toutes_les' => 'intervalle']);
        if ($data['nombre'] > 1 && empty($data['toutes_les'])) {
            throw ValidationException::withMessages(['toutes_les' => 'Indiquez l\'intervalle entre deux soins.']);
        }
        $ligne = $data['ordonnance_ligne_id'] ?? null;
        if ($ligne && ! Ordonnance::where('patient_id', $patient->id)->whereNotNull('valide_le')->whereHas('lignes', fn ($q) => $q->whereKey($ligne))->exists()) {
            throw ValidationException::withMessages(['ordonnance_ligne_id' => 'Cette prescription n\'est pas une prescription validée de ce patient.']);
        }

        DB::transaction(function () use ($data, $patient, $request, $ligne) {
            $serie = (string) Str::uuid();
            for ($i = 0; $i < $data['nombre']; $i++) {
                SoinPlanifie::create([
                    'patient_id' => $patient->id, 'ordonnance_ligne_id' => $ligne, 'serie' => $serie, 'type' => $data['type'], 'libelle' => $data['libelle'], 'consigne' => $data['consigne'] ?? null,
                    'prevu_le' => Carbon::parse($data['debut'])->addHours($i * (int) ($data['toutes_les'] ?? 0)), 'user_id' => $request->user()->id,
                ]);
            }
        });

        return redirect()->back()->with('success', $data['nombre'] > 1 ? "{$data['nombre']} soins planifiés." : 'Soin planifié.');
    }

    /** Un soin non fait garde sa raison : c'est une information médicale. */
    public function executer(Request $request, SoinPlanifie $soin)
    {
        $data = $request->validate([
            'fait' => 'required|boolean',
            'commentaire' => 'required_if:fait,false,0|nullable|string|max:500',
        ], ['commentaire.required_if' => 'Dites pourquoi le soin n\'a pas été fait.']);

        DB::transaction(function () use ($soin, $data, $request) {
            if (SoinPlanifie::lockForUpdate()->find($soin->id)->statut !== SoinPlanifie::A_FAIRE) {
                throw ValidationException::withMessages(['soin' => 'Ce soin a déjà été noté par un collègue.']);
            }
            $soin->update(['statut' => $data['fait'] ? SoinPlanifie::FAIT : SoinPlanifie::NON_FAIT, 'commentaire' => $data['commentaire'] ?? null, 'fait_le' => now(), 'fait_par_id' => $request->user()->id]);
            if ($data['fait']) {
                Acte::realise($soin, $soin->patient_id, ["soin:{$soin->type}", 'soin'], $soin->libelle, 'Soins');
            }
        });

        return redirect()->back()->with('success', $data['fait'] ? 'Soin noté comme fait.' : 'Soin noté comme non fait.');
    }

    /** Retire un soin à venir, ou toute la suite de sa série. */
    public function destroy(Request $request, SoinPlanifie $soin)
    {
        if ($soin->statut !== SoinPlanifie::A_FAIRE) {
            throw ValidationException::withMessages(['soin' => 'Un soin déjà noté ne se retire pas.']);
        }
        $lignes = $request->boolean('suite') ? SoinPlanifie::aFaire()->where('serie', $soin->serie)->where('prevu_le', '>=', $soin->prevu_le)->get() : collect([$soin]);
        $lignes->each->delete();

        return redirect()->back()->with('success', $lignes->count().' soin(s) retiré(s) du plan.');
    }

    public function constantes(Request $request, Patient $patient)
    {
        [$regles, $noms] = Constantes::regles('mesures', 'required');
        $data = $request->validate([...$regles, 'note' => 'nullable|string|max:500'], [], $noms);
        if (! $mesures = Constantes::nettoyer($data['mesures'])) {
            throw ValidationException::withMessages(['mesures' => 'Saisissez au moins une mesure.']);
        }
        ReleveConstantes::create(['patient_id' => $patient->id, 'user_id' => $request->user()->id, 'mesures' => $mesures, 'note' => $data['note'] ?? null, 'pris_le' => now()]);

        return redirect()->back()->with('success', 'Constantes enregistrées.');
    }
}
