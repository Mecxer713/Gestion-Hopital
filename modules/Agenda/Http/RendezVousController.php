<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Agenda\Http;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Extensions;
use App\Support\Disponibilite;
use App\Support\Tableau;
use App\Support\Tenant;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Modules\Agenda\Events\PatientArrived;
use Modules\Agenda\Jobs\SendAppointmentReminderEmail;
use Modules\Agenda\Models\RendezVous;
use Modules\Patients\Models\Patient;

class RendezVousController extends Controller
{
    /**
     * Vue principale — Calendrier complet.
     */
    public function index(Request $request)
    {
        $user = $request->user();

        // Plage de dates pour le calendrier (par défaut : mois courant)
        $start = $request->get('start', now()->startOfMonth()->toDateString());
        $end   = $request->get('end',   now()->endOfMonth()->toDateString());

        $query = RendezVous::with(['patient:id,nom_pat', 'medecin:id,name'])
            ->inRange($start, $end)
            ->byMedecin($request->get('medecin_id'))
            ->byStatut($request->get('statut'));

        // Filtre par hôpital si pas SuperAdmin
        if (!$user->hasRole('SuperAdmin') && $user->proprietaite_id) {
            $query->where('proprietaite_id', $user->proprietaite_id);
        }

        if ($request->boolean('excel')) {
            return Tableau::de($query->orderBy('date_heure'), 'RENDEZVOUS')->excel('rendez-vous', [
                'Début' => 'date_heure', 'Fin' => 'date_heure_fin', 'Patient' => 'patient.nom_pat', 'Médecin' => 'medecin.name', 'Motif' => 'motif', 'Type' => 'type_consultation', 'Salle' => 'salle', 'Statut' => 'statut', 'Notes' => 'notes',
            ])->telecharger();
        }

        $rendezvous = $query->orderBy('date_heure')->get()->map(fn ($rdv) => $this->formatEvent($rdv));

        // Listes pour les filtres
        $medecins = User::role('Médecin')
            ->when(Tenant::id(), fn ($q, $id) => $q->where('proprietaite_id', $id))
            ->select('id', 'name')
            ->get();

        $patients = Patient::when(!$user->hasRole('SuperAdmin') && $user->proprietaite_id,
                fn($q) => $q->where('proprietaite_id', $user->proprietaite_id)
            )
            ->select('id', 'nom_pat')
            ->orderBy('nom_pat')
            ->get();

        return Inertia::render('Agenda/Index', [
            'events'   => $rendezvous,
            'medecins' => $medecins,
            'patients' => $patients,
            'statuts'  => RendezVous::STATUTS,
            'filters'  => $request->only(['start', 'end', 'medecin_id', 'statut']),
        ]);
    }

    /**
     * Endpoint AJAX — retourne les événements en JSON pour une plage de dates.
     */
    public function events(Request $request)
    {
        $user  = $request->user();
        $start = $request->get('start', now()->startOfMonth()->toDateString());
        $end   = $request->get('end',   now()->endOfMonth()->toDateString());

        $query = RendezVous::with(['patient:id,nom_pat', 'medecin:id,name'])
            ->inRange($start, $end)
            ->byMedecin($request->get('medecin_id'))
            ->byStatut($request->get('statut'));

        if (!$user->hasRole('SuperAdmin') && $user->proprietaite_id) {
            $query->where('proprietaite_id', $user->proprietaite_id);
        }

        return response()->json(
            $query->orderBy('date_heure')->get()->map(fn($rdv) => $this->formatEvent($rdv))
        );
    }

    /**
     * Formater un RDV en objet événement pour le calendrier.
     */
    private function formatEvent(RendezVous $rdv): array
    {
        $color = RendezVous::STATUT_COLORS[$rdv->statut] ?? RendezVous::STATUT_COLORS['Planifié'];
        $clinique = ! auth()->user()->hasRole('SuperAdmin');

        return [
            'id'               => $rdv->id,
            'title'            => $rdv->patient?->nom_pat ?? 'Patient inconnu',
            'patient'          => $rdv->patient?->nom_pat,
            'patient_id'       => $rdv->patient_id,
            'medecin'          => $rdv->medecin?->name,
            'medecin_id'       => $rdv->medecin_id,
            // Heure locale de l'hôpital, sans fuseau, pour que l'agenda affiche l'heure saisie.
            'start'            => $rdv->date_heure->format('Y-m-d\TH:i:s'),
            'end'              => $rdv->date_heure_fin?->format('Y-m-d\TH:i:s')
                                  ?? $rdv->date_heure->copy()->addMinutes(30)->format('Y-m-d\TH:i:s'),
            'date_heure'       => $rdv->date_heure->format('Y-m-d\TH:i'),
            'date_heure_fin'   => $rdv->date_heure_fin?->format('Y-m-d\TH:i'),
            // La plateforme voit l'agenda, pas les raisons médicales.
            'motif'            => $clinique ? $rdv->motif : null,
            'type_consultation'=> $rdv->type_consultation,
            'salle'            => $rdv->salle,
            'notes'            => $clinique ? $rdv->notes : null,
            'statut'           => $rdv->statut,
            'color'            => $color,
            'duration_minutes' => $rdv->duration_minutes,
        ];
    }

    public function create()
    {
        $user     = auth()->user();
        $patients = Patient::when(!$user->hasRole('SuperAdmin') && $user->proprietaite_id,
                fn($q) => $q->where('proprietaite_id', $user->proprietaite_id)
            )->select('id', 'nom_pat')->orderBy('nom_pat')->get();

        $medecins = User::role('Médecin')
            ->when(Tenant::id(), fn ($q, $id) => $q->where('proprietaite_id', $id))->select('id', 'name')->get();

        return Inertia::render('Agenda/Create', [
            'patients' => $patients,
            'medecins' => $medecins,
            'statuts'  => RendezVous::STATUTS,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'patient_id'        => ['required', 'integer', Tenant::exists('patients')],
            'medecin_id'        => ['required', 'integer', Tenant::exists('users', 'id', false)],
            'date_heure'        => 'required|date',
            'date_heure_fin'    => 'nullable|date|after:date_heure',
            'motif'             => 'required|string|max:255',
            'type_consultation' => 'nullable|string|max:100',
            'salle'             => 'nullable|string|max:50',
            'notes'             => 'nullable|string|max:2000',
            'statut'            => 'required|in:' . implode(',', RendezVous::STATUTS),
        ]);

        $this->verifierPresence($validated);
        RendezVous::create($validated);

        if ($request->wantsJson()) {
            return response()->json(['success' => true]);
        }

        return redirect()->route('rendezvous.index')
            ->with('success', 'Rendez-vous créé avec succès.');
    }

    /** Le médecin et la salle doivent être libres : pas d'absence, de congé, d'opération ni d'autre rendez-vous. */
    private function verifierPresence(array $rdv, ?int $sauf = null): void
    {
        $debut = Carbon::parse($rdv['date_heure']);
        $fin = isset($rdv['date_heure_fin']) ? Carbon::parse($rdv['date_heure_fin']) : $debut->copy()->addMinutes(30);
        Disponibilite::exiger('date_heure', (int) $rdv['medecin_id'], $rdv['salle'] ?? null, $debut, $fin, $sauf ? ['rendezvous', $sauf] : null);
    }

    public function show(RendezVous $rendezvou)
    {
        return response()->json($this->formatEvent($rendezvou->load(['patient', 'medecin'])));
    }

    public function update(Request $request, RendezVous $rendezvou)
    {
        $validated = $request->validate([
            'patient_id'        => ['required', 'integer', Tenant::exists('patients')],
            'medecin_id'        => ['required', 'integer', Tenant::exists('users', 'id', false)],
            'date_heure'        => 'required|date',
            'date_heure_fin'    => 'nullable|date|after:date_heure',
            'motif'             => 'required|string|max:255',
            'type_consultation' => 'nullable|string|max:100',
            'salle'             => 'nullable|string|max:50',
            'notes'             => 'nullable|string|max:2000',
            'statut'            => 'required|in:' . implode(',', RendezVous::STATUTS),
        ]);

        // Clôturer un ancien rendez-vous reste possible, même pendant une absence.
        $rendezvou->fill($validated);
        if ($rendezvou->isDirty(['medecin_id', 'date_heure', 'date_heure_fin', 'salle'])) {
            $this->verifierPresence($validated, $rendezvou->id);
        }
        $rendezvou->save();

        if ($request->wantsJson()) {
            return response()->json($this->formatEvent($rendezvou->fresh(['patient', 'medecin'])));
        }

        return redirect()->route('rendezvous.index')
            ->with('success', 'Rendez-vous mis à jour.');
    }

    /**
     * Mise à jour rapide du statut (depuis le calendrier).
     */
    public function updateStatus(Request $request, RendezVous $rendezvou)
    {
        $request->validate([
            'statut' => 'required|in:' . implode(',', RendezVous::STATUTS),
        ]);

        $rendezvou->update(['statut' => $request->statut]);

        return response()->json($this->formatEvent($rendezvou->fresh(['patient', 'medecin'])));
    }

    /**
     * Déplacer un RDV (drag & drop).
     */
    public function move(Request $request, RendezVous $rendezvou)
    {
        $request->validate([
            'date_heure'     => 'required|date',
            'date_heure_fin' => 'nullable|date|after:date_heure',
        ]);

        $debut = Carbon::parse($request->date_heure);

        // Sans nouvelle heure de fin, le rendez-vous garde sa durée.
        $fin = $request->filled('date_heure_fin')
            ? Carbon::parse($request->date_heure_fin)
            : $debut->copy()->addMinutes($rendezvou->duration_minutes);

        $this->verifierPresence(['medecin_id' => $rendezvou->medecin_id, 'salle' => $rendezvou->salle, 'date_heure' => $debut, 'date_heure_fin' => $fin], $rendezvou->id);
        $rendezvou->update(['date_heure' => $debut, 'date_heure_fin' => $fin]);

        return response()->json($this->formatEvent($rendezvou->fresh(['patient', 'medecin'])));
    }

    /**
     * Notifications : RDV des prochaines 24h.
     */
    public function notifications(Request $request)
    {
        $user  = $request->user();

        // Appelé depuis l'en-tête de toutes les pages, quel que soit le rôle.
        if (! $user->can('RENDEZVOUS:READ')) {
            return response()->json(['notifications' => [], 'count' => 0]);
        }

        $query = RendezVous::with(['patient:id,nom_pat', 'medecin:id,name'])
            ->upcoming(24);

        if (!$user->hasRole('SuperAdmin') && $user->proprietaite_id) {
            $query->where('proprietaite_id', $user->proprietaite_id);
        }

        $rdvs = $query->orderBy('date_heure')->limit(20)->get();

        $notifications = $rdvs->map(function ($rdv) {
            $minutesDiff = (int) now()->diffInMinutes($rdv->date_heure, false);
            $label = match (true) {
                $minutesDiff <= 15  => '⚡ Dans ' . $minutesDiff . ' min',
                $minutesDiff <= 60  => '⏰ Dans ' . round($minutesDiff / 60, 1) . 'h',
                $minutesDiff <= 120 => '⏰ Dans ' . round($minutesDiff / 60, 1) . 'h',
                default             => '📅 ' . $rdv->date_heure->format('H:i'),
            };

            return [
                'id'        => $rdv->id,
                'label'     => $label,
                'patient'   => $rdv->patient?->nom_pat,
                'medecin'   => $rdv->medecin?->name,
                'date_heure'=> $rdv->date_heure->format('d/m H:i'),
                'statut'    => $rdv->statut,
                'urgent'    => $minutesDiff <= 15,
                'color'     => RendezVous::STATUT_COLORS[$rdv->statut] ?? RendezVous::STATUT_COLORS['Planifié'],
            ];
        });

        return response()->json([
            'notifications' => $notifications,
            'count'         => $notifications->filter(fn($n) => $n['urgent'])->count(),
        ]);
    }

    public function sendReminder(RendezVous $rendezvou)
    {
        if (! $rendezvou->patient?->email) {
            $message = "Ce patient n'a pas d'adresse e-mail enregistrée.";

            return request()->wantsJson()
                ? response()->json(['message' => $message], 422)
                : redirect()->back()->with('error', $message);
        }

        SendAppointmentReminderEmail::dispatch($rendezvou);

        if (request()->wantsJson()) {
            return response()->json(['success' => true]);
        }

        return redirect()->back()->with('success', 'Rappel envoyé !');
    }

    public function markArrived(RendezVous $rendezvou)
    {
        $rendezvou->update(['statut' => 'En cours']);
        if ($rendezvou->patient) {
            Extensions::appeler('patient.arrive', $rendezvou->patient, ['type' => 'Consultation', 'motif' => mb_substr((string) $rendezvou->motif, 0, 500) ?: 'Rendez-vous', 'medecin_id' => $rendezvou->medecin_id]);
            Extensions::appeler('visite.ouverte', $rendezvou->patient, 'Consultation', (string) $rendezvou->motif ?: 'Rendez-vous');
        }
        broadcast(new PatientArrived($rendezvou));

        if (request()->wantsJson()) {
            return response()->json(['success' => true]);
        }

        return redirect()->back()->with('success', 'Patient marqué comme arrivé !');
    }

    public function destroy(RendezVous $rendezvou)
    {
        $rendezvou->delete();

        if (request()->wantsJson()) {
            return response()->json(['success' => true]);
        }

        return redirect()->route('rendezvous.index')
            ->with('success', 'Rendez-vous supprimé.');
    }
}
