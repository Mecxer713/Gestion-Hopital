<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Imagerie;

use App\Modules\Extensions;
use App\Modules\Module;
use Illuminate\Support\Carbon;
use Modules\Imagerie\Fhir\ImagerieFhir;
use Modules\Imagerie\Models\DemandeImagerie;
use Modules\Patients\Models\Patient;
use Modules\Patients\PatientsModule;

class ImagerieModule extends Module
{
    public static function description(): string
    {
        return 'Demandes de radiographie, échographie et scanner, images et comptes rendus.';
    }

    public static function dependances(): array
    {
        return [PatientsModule::class];
    }

    public static function droits(): array
    {
        return [
            'IMAGERIE' => [
                'libelle' => 'Examens d\'imagerie', 'clinique' => true, 'sauf_admin' => 'VALIDATE AMEND',
                'actions' => ['READ' => 'Consulter', 'CREATE' => 'Demander', 'SCHEDULE' => 'Planifier l\'examen', 'UPDATE' => 'Ajouter ou retirer des images', 'VALIDATE' => 'Signer le compte rendu', 'AMEND' => 'Ajouter un avenant', 'DELETE' => 'Supprimer', 'PRINT' => 'Imprimer'],
                'roles' => ['Directeur médical' => 'READ PRINT', 'Médecin' => 'READ CREATE PRINT', 'Infirmier' => 'READ', 'Radiologue' => 'READ SCHEDULE UPDATE VALIDATE AMEND PRINT'],
            ],
        ];
    }

    public static function menu(): array
    {
        return [[
            'section' => 'medical', 'nom' => 'imaging', 'route' => 'imagerie.index', 'icone' => 'Scan', 'couleur' => 'text-sky-500', 'ordre' => 121,
        ]];
    }

    protected function demarrer(): void
    {
        Extensions::ajouter('facturation.declencheurs', 'imagerie', fn () => ['imagerie' => 'Tout examen d\'imagerie', ...collect(DemandeImagerie::MODALITES)->mapWithKeys(fn ($m) => ["imagerie:{$m}" => "Imagerie : {$m}"])]);
        Extensions::ajouter('salle.occupee', 'imagerie', function (string $salle, \Carbon\CarbonInterface $debut, \Carbon\CarbonInterface $fin, ?array $sauf) {
            $autre = DemandeImagerie::whereRaw('lower(salle) = ?', [$salle])->whereNull('valide_le')->where('planifie_le', '<', $fin)->where('planifie_le', '>', $debut->copy()->subDay())
                ->when(($sauf[0] ?? null) === 'imagerie', fn ($q) => $q->whereKeyNot($sauf[1]))->get()
                ->first(fn (DemandeImagerie $d) => $d->planifie_le->copy()->addMinutes($d->duree)->gt($debut));

            return $autre ? "Cette salle est prise par l'examen {$autre->num_demande} à {$autre->planifie_le->format('H:i')}." : null;
        });
        Extensions::ajouter('fhir', 'DiagnosticReport:imagerie', fn () => new ImagerieFhir);

        Extensions::ajouter('patient.rattachements', 'imagerie', fn () => [DemandeImagerie::class, 'patient_id']);
        Extensions::ajouter('patient.dossier', 'imagerie', fn (Patient $p, $user, ?int $limite = 50) => ! $user->can('IMAGERIE:READ') ? null : [
            'titre' => 'Imagerie', 'ordre' => 35, 'action' => ['texte' => 'Demander un examen', 'url' => route('imagerie.create', ['patient' => $p->id])],
            'colonnes' => [['key' => 'date', 'label' => 'Date', 'type' => 'date'], ['key' => 'lien', 'label' => 'Examen', 'type' => 'lien'], ['key' => 'conclusion', 'label' => 'Conclusion'], ['key' => 'statut', 'label' => 'Statut', 'type' => 'statut']],
            'lignes' => DemandeImagerie::where('patient_id', $p->id)->latest('id')->limit($limite)->get()->map(fn (DemandeImagerie $d) => [
                'id' => $d->id, 'date' => $d->created_at->toDateString(), 'conclusion' => $d->conclusion, 'statut' => $d->statut,
                'lien' => ['texte' => "{$d->modalite}, {$d->region}", 'url' => route('imagerie.show', $d)],
            ]),
        ]);
        Extensions::ajouter('rapport.activite', 'imagerie', fn ($debut, $fin) => ['Examens d\'imagerie' => DemandeImagerie::whereBetween('realise_le', [$debut, $fin])->count()]);
        Extensions::ajouter('sauvegarde.dossiers', 'imagerie', fn () => 'imagerie');
    }
}
