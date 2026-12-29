<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Transferts;

use App\Modules\Extensions;
use App\Modules\Module;
use App\Support\Tenant;
use Modules\Confidentialite\ConfidentialiteModule;
use Modules\Patients\Models\Patient;
use Modules\Patients\PatientsModule;
use Modules\Transferts\Models\Transfert;
use Modules\Transferts\Services\StatistiquesTransferts;

class TransfertsModule extends Module
{
    public static function description(): string
    {
        return 'Envoi du dossier d\'un patient à un autre hôpital de la plateforme, avec son accord.';
    }

    public static function dependances(): array
    {
        return [PatientsModule::class, ConfidentialiteModule::class];
    }

    public static function droits(): array
    {
        return [
            'TRANSFERTS' => [
                'libelle' => 'Transferts entre hôpitaux', 'clinique' => true, 'sauf_admin' => 'CREATE VALIDATE',
                'actions' => ['READ' => 'Consulter', 'CREATE' => 'Envoyer un dossier', 'VALIDATE' => 'Accepter ou refuser', 'EXPORT' => 'Exporter en Excel'],
                'roles' => ['Directeur médical' => 'READ EXPORT', 'Médecin' => 'READ CREATE VALIDATE', 'Infirmier' => 'READ'],
            ],
        ];
    }

    public static function menu(): array
    {
        return [[
            'section' => 'patients', 'nom' => 'transfers', 'route' => 'transferts.index', 'icone' => 'ArrowRightLeft', 'ordre' => 103,
        ]];
    }

    protected function demarrer(): void
    {
        Extensions::ajouter('statistiques', 'transferts', fn () => new StatistiquesTransferts);
        Extensions::ajouter('patient.rattachements', 'transferts', fn () => [Transfert::class, 'patient_id']);
        Extensions::ajouter('patient.rattachements', 'transferts_recus', fn () => [Transfert::class, 'patient_destination_id']);
        Extensions::ajouter('rapport.sanitaire', 'transferts', fn ($debut, $fin) => ['Transferts' => [
            'Envoyés' => Transfert::where('proprietaite_id', Tenant::id())->where('statut', '!=', Transfert::ANNULE)->whereBetween('created_at', [$debut, $fin])->count(),
            'Reçus' => Transfert::where('destination_id', Tenant::id())->whereBetween('created_at', [$debut, $fin])->count(),
        ]]);
        Extensions::ajouter('patient.dossier', 'transferts', fn (Patient $p, $user, ?int $limite = 50) => ! $user->can('TRANSFERTS:READ') ? null : [
            'titre' => 'Transferts', 'ordre' => 55, 'action' => ['texte' => 'Transférer vers un autre hôpital', 'url' => route('transferts.create', $p)],
            'colonnes' => [['key' => 'date', 'label' => 'Date', 'type' => 'date'], ['key' => 'lien', 'label' => 'Hôpital', 'type' => 'lien'], ['key' => 'motif', 'label' => 'Motif'], ['key' => 'statut', 'label' => 'Statut', 'type' => 'statut']],
            'lignes' => Transfert::with('proprietaite:id,nom_firme', 'destination:id,nom_firme')->where(fn ($q) => $q->where('patient_id', $p->id)->orWhere('patient_destination_id', $p->id))
                ->latest('id')->limit($limite)->get()->map(fn (Transfert $t) => [
                    'id' => $t->id, 'date' => $t->created_at->toDateString(), 'motif' => $t->motif, 'statut' => $t->statut,
                    'lien' => ['texte' => $t->patient_id === $p->id ? "Vers {$t->destination->nom_firme}" : "De {$t->proprietaite->nom_firme}", 'url' => route('transferts.show', $t)],
                ]),
        ]);
    }
}
