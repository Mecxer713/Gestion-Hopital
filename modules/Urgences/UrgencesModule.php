<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Urgences;

use App\Support\Listes;
use App\Models\Service;
use App\Models\User;
use App\Modules\Extensions;
use App\Modules\Module;
use Modules\Patients\Models\Patient;
use Modules\Patients\PatientsModule;
use Modules\Urgences\Fhir\PassageFhir;
use Modules\Urgences\Models\Passage;
use Modules\Urgences\Services\FileAttenteService;
use Modules\Urgences\Services\StatistiquesUrgences;

class UrgencesModule extends Module
{
    public static function description(): string
    {
        return 'Accueil des urgences et des consultations : tri par gravité, file d\'attente et écran d\'appel.';
    }

    public static function dependances(): array
    {
        return [PatientsModule::class];
    }

    public static function droits(): array
    {
        return [
            'URGENCES' => [
                'libelle' => 'Urgences et file d\'attente', 'clinique' => true, 'sauf_admin' => 'UPDATE VALIDATE',
                'actions' => ['READ' => 'Consulter', 'CREATE' => 'Enregistrer une arrivée', 'CALL' => 'Appeler un patient', 'UPDATE' => 'Trier et prendre en charge', 'VALIDATE' => 'Terminer le passage'],
                'roles' => ['Directeur médical' => 'READ', 'Médecin' => 'READ CREATE CALL UPDATE VALIDATE', 'Infirmier' => 'READ CREATE CALL UPDATE', 'Réceptionniste' => 'READ CREATE CALL'],
            ],
        ];
    }

    public static function listes(): array
    {
        return [
            'urgences.orientations' => ['libelle' => 'Orientations après les urgences', 'options' => Passage::ORIENTATIONS, 'fixes' => ['Hospitalisation', 'Parti sans soins', 'Décès']],
        ];
    }

    public static function menu(): array
    {
        return [[
            'section' => 'patients', 'nom' => 'emergency', 'route' => 'urgences.index', 'icone' => 'Siren', 'ordre' => 101,
        ]];
    }

    protected function demarrer(): void
    {
        Extensions::ajouter('statistiques', 'urgences', fn () => new StatistiquesUrgences);
        Extensions::ajouter('fhir', 'Encounter:passage', fn () => new PassageFhir);
        // Une admission place le patient dans la bonne file, sans le saisir deux fois.
        Extensions::ajouter('visite.ouverte', 'urgences', function (Patient $p, string $type, string $motif) {
            $file = ['Urgence' => 'Urgences', 'Consultation' => 'Consultation'][$type] ?? null;
            if ($file && ! Passage::where('patient_id', $p->id)->where('statut', '!=', Passage::TERMINE)->exists()) {
                app(FileAttenteService::class)->accueillir(['file' => $file, 'patient_id' => $p->id, 'motif' => $motif], $p->proprietaite_id);
            }
        });
        // L'équipe des urgences suit les patients de sa file.
        Extensions::ajouter('patient.rattache', 'urgences', fn (User $user, Patient $p, array $services) => Passage::where('patient_id', $p->id)->where('statut', '!=', Passage::TERMINE)
            ->when(! Service::whereIn('id', $services)->where('type', 'Urgences')->exists(), fn ($q) => $q->where('soignant_id', $user->id))->exists());
        Extensions::ajouter('patient.rattachements', 'passages', fn () => [Passage::class, 'patient_id']);
        Extensions::ajouter('patient.dossier', 'passages', fn (Patient $p, $user, ?int $limite = 50) => ! $user->can('URGENCES:READ') ? null : [
            'titre' => 'Passages aux urgences et en consultation', 'ordre' => 15,
            'colonnes' => [['key' => 'date', 'label' => 'Arrivée', 'type' => 'dateHeure'], ['key' => 'lien', 'label' => 'Motif', 'type' => 'lien'], ['key' => 'niveau', 'label' => 'Niveau'], ['key' => 'orientation', 'label' => 'Orientation', 'vide' => 'En cours']],
            'lignes' => Passage::where('patient_id', $p->id)->latest('arrive_le')->limit($limite)->get()->map(fn (Passage $x) => [
                'id' => $x->id, 'date' => $x->arrive_le->format('Y-m-d H:i'), 'niveau' => $x->niveau, 'orientation' => $x->orientation,
                'lien' => ['texte' => $x->motif, 'url' => route('urgences.show', $x)],
            ]),
        ]);
        Extensions::ajouter('rapport.activite', 'urgences', fn ($debut, $fin) => ['Passages aux urgences' => Passage::where('file', 'Urgences')->whereBetween('arrive_le', [$debut, $fin])->count()]);
        Extensions::ajouter('rapport.sanitaire', 'urgences', function ($debut, $fin) {
            $passages = fn () => Passage::where('file', 'Urgences')->whereBetween('arrive_le', [$debut, $fin]);
            $orientations = $passages()->toBase()->selectRaw('orientation, count(*) as total')->groupBy('orientation')->pluck('total', 'orientation');

            return ['Urgences' => [
                'Passages' => (int) $orientations->sum(),
                'Niveaux 1 et 2' => $passages()->where('niveau', '<=', 2)->count(),
                ...collect(Listes::toutes('urgences.orientations'))->mapWithKeys(fn ($o) => [$o => (int) ($orientations[$o] ?? 0)]),
            ]];
        });
    }
}
