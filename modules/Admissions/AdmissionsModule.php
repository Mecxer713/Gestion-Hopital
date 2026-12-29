<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Admissions;

use App\Models\User;
use App\Modules\Extensions;
use App\Modules\Module;
use App\Support\Etiquette;
use Modules\Admissions\Models\Visite;
use Modules\Admissions\Services\AdmissionService;
use Modules\Admissions\Services\StatistiquesVisites;
use Modules\Facturation\FacturationModule;
use Modules\Patients\Models\Patient;
use Modules\Patients\PatientsModule;

class AdmissionsModule extends Module
{
    public static function description(): string
    {
        return 'Accueil et admissions : chaque visite ouvre le compte du patient et le place dans la file de son service.';
    }

    public static function dependances(): array
    {
        return [PatientsModule::class, FacturationModule::class];
    }

    public static function droits(): array
    {
        return [
            'ADMISSIONS' => [
                'libelle' => 'Admissions et visites',
                'actions' => ['READ' => 'Consulter', 'CREATE' => 'Admettre', 'UPDATE' => 'Modifier et transférer de service', 'DISCHARGE' => 'Enregistrer la sortie', 'DELETE' => 'Annuler une visite', 'EXPORT' => 'Exporter en Excel'],
                'roles' => ['SuperAdmin' => 'READ', 'Directeur médical' => 'READ EXPORT', 'Réceptionniste' => 'READ CREATE UPDATE DISCHARGE DELETE', 'Infirmier' => 'READ CREATE UPDATE DISCHARGE', 'Médecin' => 'READ UPDATE DISCHARGE', 'Comptable' => 'READ'],
            ],
        ];
    }

    public static function listes(): array
    {
        return [
            'admissions.types' => ['libelle' => 'Types de visite', 'options' => Visite::TYPES, 'fixes' => ['Consultation', 'Urgence']],
            'admissions.modes' => ['libelle' => 'Modes d\'arrivée', 'options' => Visite::MODES, 'fixes' => ['Ambulance']],
            'admissions.issues' => ['libelle' => 'Issues d\'une visite', 'options' => Visite::ISSUES],
        ];
    }

    public static function menu(): array
    {
        return [['section' => 'patients', 'nom' => 'admissions', 'route' => 'admissions.index', 'icone' => 'DoorOpen', 'ordre' => 99]];
    }

    protected function demarrer(): void
    {
        Extensions::ajouter('statistiques', 'visites', fn () => new StatistiquesVisites);
        // Un patient signalé présent par un autre module (rendez-vous, urgences) reçoit sa visite.
        Extensions::ajouter('patient.arrive', 'admissions', fn (Patient $p, array $visite) => app(AdmissionService::class)->arrivee($p, $visite));
        Extensions::ajouter('patient.rattache', 'admissions', fn (User $user, Patient $p, array $services) => Visite::enCours()->where('patient_id', $p->id)
            ->where(fn ($q) => $q->whereIn('service_id', $services)->orWhere('medecin_id', $user->id))->exists());
        Extensions::ajouter('service.patients', 'admissions', fn (int $service) => Visite::enCours()->where('service_id', $service)->pluck('patient_id')->all());
        Extensions::ajouter('patient.rattachements', 'visites', fn () => [Visite::class, 'patient_id']);
        Extensions::ajouter('patient.dossier', 'visites', fn (Patient $p, $user, ?int $limite = 50) => ! $user->can('ADMISSIONS:READ') ? null : [
            'titre' => 'Visites', 'ordre' => 5, 'action' => ['texte' => 'Nouvelle visite', 'url' => route('admissions.create', ['patient' => $p->id]), 'entete' => true],
            'colonnes' => [['key' => 'date', 'label' => 'Arrivée', 'type' => 'dateHeure'], ['key' => 'lien', 'label' => 'Visite', 'type' => 'lien'], ['key' => 'type', 'label' => 'Type'], ['key' => 'service', 'label' => 'Service'], ['key' => 'medecin', 'label' => 'Médecin'], ['key' => 'statut', 'label' => 'Statut']],
            'lignes' => Visite::with('service:id,nom', 'medecin:id,name')->where('patient_id', $p->id)->latest('arrivee_le')->limit($limite)->get()->map(fn (Visite $v) => [
                'id' => $v->id, 'date' => $v->arrivee_le->format('Y-m-d H:i'), 'type' => $v->type, 'service' => $v->service?->nom, 'medecin' => $v->medecin?->name, 'statut' => $v->statut,
                'lien' => ['texte' => $v->numero, 'url' => route('admissions.show', $v)],
            ]),
        ]);
        Extensions::ajouter('rapport.activite', 'admissions', fn ($debut, $fin) => ['Visites' => Visite::where('statut', '!=', Visite::ANNULEE)->whereBetween('arrivee_le', [$debut, $fin])->count()]);
        Extensions::ajouter('etiquettes', 'visite', fn () => [
            'titre' => 'Visite', 'module' => 'Admissions', 'droit' => 'ADMISSIONS:READ', 'largeur' => 62, 'hauteur' => 29,
            'champs' => ['numero' => 'N° de visite', 'type' => 'Type', 'service' => 'Service', 'medecin' => 'Médecin', 'arrivee' => 'Arrivée', 'nom' => 'Patient', 'num_dossier' => 'N° de dossier'],
            'exemple' => ['numero' => 'VIS-2026-00101', 'type' => 'Consultation', 'service' => 'Médecine interne', 'medecin' => 'Dr Ilunga', 'arrivee' => '28/12/2026 08:00', 'nom' => 'KABONGO Marie', 'num_dossier' => 'P-2026-00012'],
            'elements' => [Etiquette::texte('{nom}', 2, 2, 58, 5, 11, true), Etiquette::texte('Dossier {num_dossier}', 2, 7.5, 58, 4), Etiquette::texte('{type}  {service}', 2, 11.5, 58, 4), Etiquette::code('code128', '{numero}', 2, 16, 58, 7), Etiquette::texte('{numero}  {arrivee}', 2, 24, 58, 4, 7)],
            'donnees' => function (int $id) {
                $v = Visite::with('patient', 'service', 'medecin')->findOrFail($id);

                return [[
                'numero' => $v->numero, 'type' => $v->type, 'service' => $v->service?->nom, 'medecin' => $v->medecin?->name, 'arrivee' => $v->arrivee_le->format('d/m/Y H:i'), 'nom' => $v->patient->nom_pat, 'num_dossier' => $v->patient->num_dossier,
            ]];
            },
        ]);
    }
}
