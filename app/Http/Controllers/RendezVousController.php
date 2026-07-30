<?php

namespace App\Http\Controllers;

use App\Models\RendezVous;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Carbon\Carbon;
use App\Jobs\SendAppointmentReminderEmail;
use App\Events\PatientArrived;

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

        $rendezvous = $query->orderBy('date_heure')->get()->map(fn ($rdv) => $this->formatEvent($rdv));

        // Listes pour les filtres
        $medecins = User::role('Médecin')
            ->when(!$user->hasRole('SuperAdmin') && $user->proprietaite_id,
                fn($q) => $q->where('proprietaite_id', $user->proprietaite_id)
            )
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

        return [
            'id'               => $rdv->id,
            'title'            => $rdv->patient?->nom_pat ?? 'Patient inconnu',
            'patient'          => $rdv->patient?->nom_pat,
            'patient_id'       => $rdv->patient_id,
            'medecin'          => $rdv->medecin?->name,
            'medecin_id'       => $rdv->medecin_id,
            'start'            => $rdv->date_heure->toIso8601String(),
            'end'              => $rdv->date_heure_fin?->toIso8601String()
                                  ?? $rdv->date_heure->addMinutes(30)->toIso8601String(),
            'date_heure'       => $rdv->date_heure->format('Y-m-d\TH:i'),
            'date_heure_fin'   => $rdv->date_heure_fin?->format('Y-m-d\TH:i'),
            'motif'            => $rdv->motif,
            'type_consultation'=> $rdv->type_consultation,
            'salle'            => $rdv->salle,
            'notes'            => $rdv->notes,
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
            ->when(!$user->hasRole('SuperAdmin') && $user->proprietaite_id,
                fn($q) => $q->where('proprietaite_id', $user->proprietaite_id)
            )->select('id', 'name')->get();

        return Inertia::render('Agenda/Create', [
            'patients' => $patients,
            'medecins' => $medecins,
            'statuts'  => RendezVous::STATUTS,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'patient_id'        => 'required|exists:patients,id',
            'medecin_id'        => 'required|exists:users,id',
            'date_heure'        => 'required|date',
            'date_heure_fin'    => 'nullable|date|after:date_heure',
            'motif'             => 'required|string|max:255',
            'type_consultation' => 'nullable|string|max:100',
            'salle'             => 'nullable|string|max:50',
            'notes'             => 'nullable|string|max:2000',
            'statut'            => 'required|in:' . implode(',', RendezVous::STATUTS),
        ]);

        $user = $request->user();
        if ($user->proprietaite_id) {
            $validated['proprietaite_id'] = $user->proprietaite_id;
        }

        RendezVous::create($validated);

        if ($request->wantsJson()) {
            return response()->json(['success' => true]);
        }

        return redirect()->route('rendezvous.index')
            ->with('success', 'Rendez-vous créé avec succès.');
    }

    public function show(RendezVous $rendezvou)
    {
        return response()->json($this->formatEvent($rendezvou->load(['patient', 'medecin'])));
    }

    public function update(Request $request, RendezVous $rendezvou)
    {
        $validated = $request->validate([
            'patient_id'        => 'required|exists:patients,id',
            'medecin_id'        => 'required|exists:users,id',
            'date_heure'        => 'required|date',
            'date_heure_fin'    => 'nullable|date|after:date_heure',
            'motif'             => 'required|string|max:255',
            'type_consultation' => 'nullable|string|max:100',
            'salle'             => 'nullable|string|max:50',
            'notes'             => 'nullable|string|max:2000',
            'statut'            => 'required|in:' . implode(',', RendezVous::STATUTS),
        ]);

        $rendezvou->update($validated);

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

        $rendezvou->update($request->only(['date_heure', 'date_heure_fin']));

        return response()->json($this->formatEvent($rendezvou->fresh(['patient', 'medecin'])));
    }

    /**
     * Notifications : RDV des prochaines 24h.
     */
    public function notifications(Request $request)
    {
        $user  = $request->user();

        $query = RendezVous::with(['patient:id,nom_pat', 'medecin:id,name'])
            ->upcoming(24);

        if (!$user->hasRole('SuperAdmin') && $user->proprietaite_id) {
            $query->where('proprietaite_id', $user->proprietaite_id);
        }

        $rdvs = $query->orderBy('date_heure')->limit(20)->get();

        $notifications = $rdvs->map(function ($rdv) {
            $minutesDiff = now()->diffInMinutes($rdv->date_heure, false);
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
        SendAppointmentReminderEmail::dispatch($rendezvou);

        if (request()->wantsJson()) {
            return response()->json(['success' => true]);
        }

        return redirect()->back()->with('success', 'Rappel envoyé !');
    }

    public function markArrived(RendezVous $rendezvou)
    {
        $rendezvou->update(['statut' => 'En cours']);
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
