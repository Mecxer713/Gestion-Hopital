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

    public static function menu(): array
    {
        return [[
            'section' => 'medical', 'nom' => 'imaging', 'route' => 'imagerie.index', 'icone' => 'Scan', 'couleur' => 'text-sky-500',
            'roles' => ['SuperAdmin', 'Admin', 'Médecin', 'Infirmier'], 'ordre' => 121,
        ]];
    }

    protected function demarrer(): void
    {
        Extensions::ajouter('fhir', 'DiagnosticReport:imagerie', fn () => new ImagerieFhir);

        Extensions::ajouter('patient.rattachements', 'imagerie', fn () => [DemandeImagerie::class, 'patient_id']);
        Extensions::ajouter('patient.dossier', 'imagerie', fn (Patient $p, $user, ?int $limite = 50) => ! $user->estSoignant() ? null : [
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
