<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Urgences;

use App\Modules\Extensions;
use App\Modules\Module;
use Modules\Patients\Models\Patient;
use Modules\Patients\PatientsModule;
use Modules\Urgences\Fhir\PassageFhir;
use Modules\Urgences\Models\Passage;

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

    public static function menu(): array
    {
        return [[
            'section' => 'medical', 'nom' => 'emergency', 'route' => 'urgences.index', 'icone' => 'Siren', 'couleur' => 'text-danger-500', 'ordre' => 101,
        ]];
    }

    protected function demarrer(): void
    {
        Extensions::ajouter('fhir', 'Encounter:passage', fn () => new PassageFhir);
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
                ...collect(Passage::ORIENTATIONS)->mapWithKeys(fn ($o) => [$o => (int) ($orientations[$o] ?? 0)]),
            ]];
        });
    }
}
