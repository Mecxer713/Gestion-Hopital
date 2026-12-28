<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Agenda;

use App\Modules\Extensions;
use App\Modules\Module;
use Illuminate\Console\Scheduling\Schedule;
use Modules\Agenda\Models\RendezVous;
use Modules\Patients\Models\Patient;
use Modules\Patients\PatientsModule;

class AgendaModule extends Module
{
    private const ROLES = ['SuperAdmin', 'Admin', 'Médecin', 'Infirmier', 'Réceptionniste'];

    public static function description(): string
    {
        return 'Rendez-vous, rappels par e-mail et SMS, planning du personnel et absences.';
    }

    public static function dependances(): array
    {
        return [PatientsModule::class];
    }

    public static function menu(): array
    {
        return [
            ['section' => 'medical', 'nom' => 'appointments', 'route' => 'rendezvous.index', 'icone' => 'Calendar', 'couleur' => 'text-blue-500', 'roles' => self::ROLES, 'ordre' => 170],
            ['section' => 'medical', 'nom' => 'duty', 'route' => 'gardes.index', 'icone' => 'CalendarClock', 'couleur' => 'text-blue-500', 'roles' => [...self::ROLES, 'Pharmacien'], 'ordre' => 171],
        ];
    }

    protected function demarrer(): void
    {
        // En journée seulement : personne ne veut un SMS à 3 heures du matin.
        $this->callAfterResolving(Schedule::class, fn ($schedule) => $schedule->command('rendezvous:rappels')
            ->everyFifteenMinutes()->between('7:00', '20:00')->withoutOverlapping());

        Patient::resolveRelationUsing('rendezVous', fn (Patient $p) => $p->hasMany(RendezVous::class));
        Extensions::ajouter('patient.rattachements', 'rendezvous', fn () => [RendezVous::class, 'patient_id']);
        Extensions::ajouter('patient.dossier', 'rendezvous', fn (Patient $p, $user, ?int $limite = 50) => ! $user->hasAnyRole(self::ROLES) ? null : [
            'titre' => 'Rendez-vous', 'ordre' => 70,
            'colonnes' => [['key' => 'date', 'label' => 'Date', 'type' => 'dateHeure'], ['key' => 'medecin', 'label' => 'Médecin'], ['key' => 'motif', 'label' => 'Motif'], ['key' => 'statut', 'label' => 'Statut', 'type' => 'statut']],
            'lignes' => $p->rendezVous()->with('medecin:id,name')->latest('date_heure')->limit($limite)->get()
                ->map(fn ($r) => ['id' => $r->id, 'date' => $r->date_heure->format('Y-m-d H:i'), 'medecin' => $r->medecin?->name, 'motif' => $r->motif, 'statut' => $r->statut]),
        ]);
        Extensions::ajouter('rapport.activite', 'agenda', fn ($debut, $fin) => [
            'Rendez-vous' => RendezVous::whereBetween('date_heure', [$debut, $fin])->count(),
            'Rendez-vous manqués' => RendezVous::whereBetween('date_heure', [$debut, $fin])->where('statut', 'Absent')->count(),
        ]);
    }
}
