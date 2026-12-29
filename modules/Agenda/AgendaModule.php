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
use Modules\Agenda\Models\Garde;
use Modules\Agenda\Models\RendezVous;
use Modules\Agenda\Services\StatistiquesRendezVous;
use Modules\Patients\Models\Patient;
use Modules\Patients\PatientsModule;

class AgendaModule extends Module
{
    public static function description(): string
    {
        return 'Rendez-vous, rappels par e-mail et SMS, planning du personnel et absences.';
    }

    public static function dependances(): array
    {
        return [PatientsModule::class];
    }

    public static function droits(): array
    {
        return [
            'RENDEZVOUS' => [
                'libelle' => 'Rendez-vous',
                'actions' => ['READ' => 'Consulter', 'CREATE' => 'Créer', 'UPDATE' => 'Modifier', 'DELETE' => 'Supprimer', 'EXPORT' => 'Exporter en Excel'],
                'roles' => ['SuperAdmin' => 'READ', 'Directeur médical' => 'READ EXPORT', 'Médecin' => 'READ CREATE UPDATE DELETE', 'Infirmier' => 'READ', 'Réceptionniste' => 'READ CREATE UPDATE DELETE'],
            ],
            'PLANNING' => [
                'libelle' => 'Planning du personnel',
                'actions' => ['READ_OWN' => 'Voir son planning', 'READ' => 'Voir tout le planning', 'CREATE' => 'Créer', 'UPDATE' => 'Modifier', 'DELETE' => 'Supprimer', 'VALIDATE' => 'Valider', 'EXPORT' => 'Exporter en Excel'],
                'roles' => ['SuperAdmin' => 'READ', 'Directeur médical' => 'READ READ_OWN UPDATE VALIDATE EXPORT', 'Réceptionniste' => 'READ READ_OWN', 'Responsable RH' => 'READ READ_OWN CREATE UPDATE DELETE EXPORT', 'Médecin' => 'READ_OWN', 'Infirmier' => 'READ_OWN', 'Pharmacien' => 'READ_OWN', 'Technicien de laboratoire' => 'READ_OWN', 'Radiologue' => 'READ_OWN', 'Comptable' => 'READ_OWN'],
            ],
        ];
    }

    public static function listes(): array
    {
        return [
            'agenda.gardes' => ['libelle' => 'Types de garde et de service', 'options' => Garde::TYPES, 'fixes' => ['Service', 'Garde', 'Astreinte', 'Absence']],
        ];
    }

    public static function menu(): array
    {
        return [
            ['section' => 'patients', 'nom' => 'appointments', 'route' => 'rendezvous.index', 'icone' => 'Calendar', 'ordre' => 102],
            ['section' => 'administration', 'nom' => 'duty', 'route' => 'gardes.index', 'icone' => 'CalendarClock', 'ordre' => 321],
        ];
    }

    protected function demarrer(): void
    {
        Extensions::ajouter('statistiques', 'rendez-vous', fn () => new StatistiquesRendezVous);
        // En journée seulement : personne ne veut un SMS à 3 heures du matin.
        $this->callAfterResolving(Schedule::class, fn ($schedule) => $schedule->command('rendezvous:rappels')
            ->everyFifteenMinutes()->between('7:00', '20:00')->withoutOverlapping());

        $occupe = function (string $colonne, mixed $valeur, $debut, $fin, ?array $sauf): ?RendezVous {
            return RendezVous::whereRaw("{$colonne} = ?", [$valeur])->whereIn('statut', ['Planifié', 'Confirmé', 'En cours'])
                ->where('date_heure', '<', $fin)->where('date_heure', '>', $debut->copy()->subDay())
                ->when(($sauf[0] ?? null) === 'rendezvous', fn ($q) => $q->whereKeyNot($sauf[1]))->get()
                ->first(fn (RendezVous $r) => ($r->date_heure_fin ?? $r->date_heure->copy()->addMinutes(30))->gt($debut));
        };
        Extensions::ajouter('personne.occupee', 'agenda', function (int $user, $debut, $fin, ?array $sauf) use ($occupe) {
            if ($absence = Garde::where(['user_id' => $user, 'type' => Garde::ABSENCE])->pendant($debut, $fin)->first()) {
                return "Cette personne est absente du {$absence->debut->format('d/m H:i')} au {$absence->fin->format('d/m H:i')}.";
            }
            $rdv = $occupe('medecin_id', $user, $debut, $fin, $sauf);

            return $rdv ? "Cette personne a déjà un rendez-vous à {$rdv->date_heure->format('H:i')}." : null;
        });
        Extensions::ajouter('salle.occupee', 'agenda', fn (string $salle, $debut, $fin, ?array $sauf) => ($rdv = $occupe('lower(salle)', $salle, $debut, $fin, $sauf))
            ? "Cette salle est prise par un rendez-vous à {$rdv->date_heure->format('H:i')}." : null);
        // Un médecin suit les patients qu'il reçoit.
        Extensions::ajouter('patient.rattache', 'agenda', fn ($user, Patient $p) => RendezVous::where(['medecin_id' => $user->id, 'patient_id' => $p->id])
            ->whereNotIn('statut', ['Annulé', 'Absent'])->whereBetween('date_heure', [now()->subDays(2), now()->addDay()])->exists());

        Patient::resolveRelationUsing('rendezVous', fn (Patient $p) => $p->hasMany(RendezVous::class));
        Extensions::ajouter('patient.rattachements', 'rendezvous', fn () => [RendezVous::class, 'patient_id']);
        Extensions::ajouter('patient.dossier', 'rendezvous', fn (Patient $p, $user, ?int $limite = 50) => ! $user->can('RENDEZVOUS:READ') ? null : [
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
