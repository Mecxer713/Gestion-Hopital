<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Soins;

use App\Modules\Extensions;
use App\Modules\Module;
use Modules\Patients\Models\Patient;
use Modules\Patients\PatientsModule;
use Modules\Soins\Fhir\ConsultationFhir;
use Modules\Soins\Fhir\PrescriptionFhir;
use Modules\Soins\Http\OrdonnanceController;
use Modules\Soins\Models\Consultation;
use Modules\Soins\Models\Fiche;
use Modules\Soins\Models\Ordonnance;
use Modules\Soins\Services\StatistiquesConsultations;
use Modules\Stock\StockModule;

class SoinsModule extends Module
{
    public static function description(): string
    {
        return 'Consultations, fiches médicales, ordonnances et alerte d\'allergie.';
    }

    public static function dependances(): array
    {
        return [PatientsModule::class, StockModule::class];
    }

    public static function droits(): array
    {
        return [
            'DMI' => [
                'libelle' => 'Dossier médical : consultations', 'clinique' => true, 'sauf_admin' => 'VALIDATE AMEND',
                'actions' => ['READ' => 'Consulter', 'CREATE' => 'Créer', 'UPDATE' => 'Modifier', 'DELETE' => 'Supprimer', 'VALIDATE' => 'Valider et signer', 'AMEND' => 'Ajouter un avenant', 'EXPORT' => 'Exporter en Excel'],
                'roles' => ['Directeur médical' => 'READ EXPORT', 'Médecin' => 'READ CREATE UPDATE VALIDATE AMEND', 'Infirmier' => 'READ'],
            ],
            'CONSTANTES' => [
                'libelle' => 'Constantes et fiches médicales', 'clinique' => true,
                'actions' => ['READ' => 'Consulter', 'CREATE' => 'Créer', 'UPDATE' => 'Modifier', 'DELETE' => 'Supprimer', 'VALIDATE' => 'Valider', 'EXPORT' => 'Exporter en Excel'],
                'roles' => ['Directeur médical' => 'READ EXPORT', 'Médecin' => 'READ', 'Infirmier' => 'READ CREATE UPDATE VALIDATE'],
            ],
            'ORDONNANCES' => [
                'libelle' => 'Ordonnances médicales', 'clinique' => true, 'sauf_admin' => 'VALIDATE',
                'actions' => ['READ' => 'Consulter', 'CREATE' => 'Créer', 'UPDATE' => 'Modifier', 'DELETE' => 'Supprimer', 'VALIDATE' => 'Valider et signer', 'PRINT' => 'Imprimer', 'EXPORT' => 'Exporter en Excel'],
                'roles' => ['Directeur médical' => 'READ PRINT EXPORT', 'Médecin' => 'READ CREATE UPDATE VALIDATE PRINT', 'Infirmier' => 'READ PRINT', 'Pharmacien' => 'READ PRINT'],
            ],
        ];
    }

    public static function menu(): array
    {
        $entree = fn (string $nom, string $route, string $icone, int $ordre) => [
            'section' => 'medical', 'nom' => $nom, 'route' => $route, 'icone' => $icone, 'ordre' => $ordre,
        ];

        return [
            $entree('consultations', 'consultations.index', 'Calendar', 110),
            $entree('medical_files', 'fiches.index', 'FileText', 111),
            $entree('prescriptions', 'ordonnances.index', 'Pill', 112),
        ];
    }

    protected function demarrer(): void
    {
        Extensions::ajouter('statistiques', 'consultations', fn () => new StatistiquesConsultations);
        Extensions::ajouter('facturation.declencheurs', 'consultation', fn () => ['consultation' => 'Consultation validée']);
        Extensions::ajouter('fhir', 'Encounter:consultation', fn () => new ConsultationFhir);
        Extensions::ajouter('fhir', 'MedicationRequest:ligne', fn () => new PrescriptionFhir);

        Patient::resolveRelationUsing('consultations', fn (Patient $p) => $p->hasMany(Consultation::class, 'numP'));
        Patient::resolveRelationUsing('fiches', fn (Patient $p) => $p->hasMany(Fiche::class, 'numP'));
        Patient::resolveRelationUsing('ordonnances', fn (Patient $p) => $p->hasMany(Ordonnance::class));

        Extensions::ajouter('licence.consultations', 'soins', fn (int $hopital) => Consultation::where('proprietaite_id', $hopital)->count());

        Extensions::ajouter('patient.rattachements', 'consultations', fn () => [Consultation::class, 'numP']);
        Extensions::ajouter('patient.rattachements', 'fiches', fn () => [Fiche::class, 'numP']);
        Extensions::ajouter('patient.rattachements', 'ordonnances', fn () => [Ordonnance::class, 'patient_id']);
        Extensions::ajouter('patient.documents', 'ordonnance', fn () => [Ordonnance::class, 'num_ordonnance', 'nom_malade', 'datedes']);

        $constantes = fn ($l) => "{$l->poids} kg · {$l->temperature} °C · {$l->taille} m";
        Extensions::ajouter('patient.dossier', 'consultations', fn (Patient $p, $user, ?int $limite = 50) => ! $user->can('DMI:READ') ? null : [
            'titre' => 'Consultations', 'ordre' => 10,
            'colonnes' => [['key' => 'date', 'label' => 'Date', 'type' => 'date'], ['key' => 'observation', 'label' => 'Observation'], ['key' => 'constantes', 'label' => 'Constantes'], ['key' => 'lien', 'label' => '', 'type' => 'lien']],
            'lignes' => $p->consultations()->latest('dateCreation')->limit($limite)->get()->map(fn ($c) => [
                'id' => $c->id, 'date' => $c->dateCreation, 'observation' => $c->observation, 'constantes' => $constantes($c),
                'lien' => ['texte' => 'Ouvrir', 'url' => route('consultations.edit', $c)],
            ]),
        ]);
        Extensions::ajouter('patient.dossier', 'ordonnances', fn (Patient $p, $user, ?int $limite = 50) => ! $user->can('ORDONNANCES:READ') ? null : [
            'titre' => 'Ordonnances', 'ordre' => 20, 'action' => ['texte' => 'Prescrire', 'url' => route('ordonnances.create', ['patient' => $p->id]), 'entete' => true],
            'colonnes' => [['key' => 'date', 'label' => 'Date', 'type' => 'date'], ['key' => 'lien', 'label' => 'Numéro', 'type' => 'lien'], ['key' => 'medicaments', 'label' => 'Médicaments'], ['key' => 'medecin', 'label' => 'Médecin']],
            'lignes' => $p->ordonnances()->latest('datedes')->limit($limite)->get()->map(fn ($o) => [
                'id' => $o->id, 'date' => $o->datedes, 'medicaments' => $o->medicaments, 'medecin' => $o->nom_medecin,
                'lien' => ['texte' => $o->num_ordonnance, 'url' => route('ordonnances.pdf', $o), 'fichier' => true],
            ]),
        ]);
        Extensions::ajouter('patient.dossier', 'fiches', fn (Patient $p, $user, ?int $limite = 50) => ! $user->can('CONSTANTES:READ') ? null : [
            'titre' => 'Fiches', 'ordre' => 90,
            'colonnes' => [['key' => 'date', 'label' => 'Date', 'type' => 'date'], ['key' => 'numero', 'label' => 'Numéro'], ['key' => 'constantes', 'label' => 'Constantes']],
            'lignes' => $p->fiches()->latest('dateCreation')->limit($limite)->get()->map(fn ($f) => ['id' => $f->id, 'date' => $f->dateCreation, 'numero' => $f->numF, 'constantes' => $constantes($f)]),
        ]);

        Extensions::ajouter('tableau', 'soins', fn (array $mois, $user) => ! $user->can('PATIENTS:READ') ? null : ['stats' => ['consultations' => Consultation::where('dateCreation', '>=', now()->startOfMonth()->toDateString())->count()]]);
        Extensions::ajouter('recherche', 'consultations', fn (string $terme, $user) => ! $user->can('DMI:READ') ? null
            : Consultation::where(fn ($q) => $q->whereLike('nomComplet', "%{$terme}%")->orWhereLike('numF', "%{$terme}%"))->take(5)->get()->map(fn ($c) => [
                'id' => $c->id, 'type' => 'Consultation', 'title' => $c->nomComplet, 'subtitle' => "Fiche No: {$c->numF}", 'url' => route('consultations.edit', $c),
            ])->all());
        Extensions::ajouter('rapport.activite', 'soins', fn ($debut, $fin) => [
            'Consultations' => Consultation::whereBetween('dateCreation', [$debut->toDateString(), $fin->toDateString()])->count(),
            'Ordonnances' => Ordonnance::whereBetween('datedes', [$debut->toDateString(), $fin->toDateString()])->count(),
        ]);
        Extensions::ajouter('documents', 'ordonnance', fn () => ['titre' => 'Ordonnance', 'module' => 'Soins', 'droit' => 'ORDONNANCES:PRINT', 'url' => fn (int $id) => route('ordonnances.pdf', $id),
            'pdf' => fn (int $id) => app(OrdonnanceController::class)->generatePdf(Ordonnance::findOrFail($id)), 'patient' => fn (int $id) => Ordonnance::findOrFail($id)->patient]);
    }
}
