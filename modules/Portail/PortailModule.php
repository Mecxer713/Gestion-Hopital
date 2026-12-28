<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Portail;

use App\Modules\Extensions;
use App\Modules\Module;
use Modules\Confidentialite\ConfidentialiteModule;
use Modules\Patients\Models\Patient;
use Modules\Patients\PatientsModule;
use Modules\Portail\Models\LienPatient;

class PortailModule extends Module
{
    public static function description(): string
    {
        return 'Liens protégés envoyés au patient par SMS pour lire un résultat, ou voir et payer une facture.';
    }

    public static function dependances(): array
    {
        return [PatientsModule::class, ConfidentialiteModule::class];
    }

    public static function droits(): array
    {
        return [
            'LIENS_PATIENT' => [
                'libelle' => 'Documents envoyés au patient',
                'actions' => ['READ' => 'Consulter', 'CREATE' => 'Créer', 'DELETE' => 'Supprimer'],
                'roles' => ['Médecin' => 'READ CREATE DELETE', 'Comptable' => 'READ CREATE DELETE', 'Réceptionniste' => 'READ CREATE DELETE'],
            ],
        ];
    }

    protected function demarrer(): void
    {
        Extensions::ajouter('patient.rattachements', 'liens', fn () => [LienPatient::class, 'patient_id']);
        Extensions::ajouter('patient.dossier', 'liens', fn (Patient $p, $user, ?int $limite = 50) => ! $user->can('LIENS_PATIENT:READ') ? null : [
            'titre' => 'Documents envoyés au patient', 'ordre' => 80, 'action' => ['texte' => 'Envoyer un document', 'url' => route('liens.index', $p)],
            'colonnes' => [['key' => 'date', 'label' => 'Créé le', 'type' => 'date'], ['key' => 'titre', 'label' => 'Document'], ['key' => 'envoi', 'label' => 'Envoi'], ['key' => 'etat', 'label' => 'État', 'type' => 'statut']],
            'lignes' => LienPatient::where('patient_id', $p->id)->latest('id')->limit($limite)->get()->map(fn (LienPatient $l) => [
                'id' => $l->id, 'date' => $l->created_at->toDateString(), 'titre' => $l->titre, 'envoi' => $l->envoi, 'etat' => $l->etat,
            ]),
        ]);
    }
}
