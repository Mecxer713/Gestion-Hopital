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
use Modules\Soins\Models\Consultation;
use Modules\Soins\Models\Fiche;
use Modules\Soins\Models\Ordonnance;
use Modules\Stock\StockModule;

class SoinsModule extends Module
{
    private const ROLES = ['SuperAdmin', 'Admin', 'Médecin', 'Infirmier'];

    public static function description(): string
    {
        return 'Consultations, fiches médicales, ordonnances et alerte d\'allergie.';
    }

    public static function dependances(): array
    {
        return [PatientsModule::class, StockModule::class];
    }

    public static function menu(): array
    {
        $entree = fn (string $nom, string $route, string $icone, string $couleur, int $ordre) => [
            'section' => 'medical', 'nom' => $nom, 'route' => $route, 'icone' => $icone, 'couleur' => $couleur, 'roles' => self::ROLES, 'ordre' => $ordre,
        ];

        return [
            $entree('consultations', 'consultations.index', 'Calendar', 'text-blue-500', 110),
            $entree('medical_files', 'fiches.index', 'FileText', 'text-indigo-500', 111),
            $entree('prescriptions', 'ordonnances.index', 'Pill', 'text-violet-500', 112),
        ];
    }

    protected function demarrer(): void
    {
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
        Extensions::ajouter('patient.dossier', 'consultations', fn (Patient $p, $user, ?int $limite = 50) => ! $user->estSoignant() ? null : [
            'titre' => 'Consultations', 'ordre' => 10,
            'colonnes' => [['key' => 'date', 'label' => 'Date', 'type' => 'date'], ['key' => 'observation', 'label' => 'Observation'], ['key' => 'constantes', 'label' => 'Constantes'], ['key' => 'lien', 'label' => '', 'type' => 'lien']],
            'lignes' => $p->consultations()->latest('dateCreation')->limit($limite)->get()->map(fn ($c) => [
                'id' => $c->id, 'date' => $c->dateCreation, 'observation' => $c->observation, 'constantes' => $constantes($c),
                'lien' => ['texte' => 'Ouvrir', 'url' => route('consultations.edit', $c)],
            ]),
        ]);
        Extensions::ajouter('patient.dossier', 'ordonnances', fn (Patient $p, $user, ?int $limite = 50) => ! $user->estSoignant() ? null : [
            'titre' => 'Ordonnances', 'ordre' => 20, 'action' => ['texte' => 'Prescrire', 'url' => route('ordonnances.create', ['patient' => $p->id]), 'entete' => true],
            'colonnes' => [['key' => 'date', 'label' => 'Date', 'type' => 'date'], ['key' => 'lien', 'label' => 'Numéro', 'type' => 'lien'], ['key' => 'medicaments', 'label' => 'Médicaments'], ['key' => 'medecin', 'label' => 'Médecin']],
            'lignes' => $p->ordonnances()->latest('datedes')->limit($limite)->get()->map(fn ($o) => [
                'id' => $o->id, 'date' => $o->datedes, 'medicaments' => $o->medicaments, 'medecin' => $o->nom_medecin,
                'lien' => ['texte' => $o->num_ordonnance, 'url' => route('ordonnances.pdf', $o), 'fichier' => true],
            ]),
        ]);
        Extensions::ajouter('patient.dossier', 'fiches', fn (Patient $p, $user, ?int $limite = 50) => ! $user->estSoignant() ? null : [
            'titre' => 'Fiches', 'ordre' => 90,
            'colonnes' => [['key' => 'date', 'label' => 'Date', 'type' => 'date'], ['key' => 'numero', 'label' => 'Numéro'], ['key' => 'constantes', 'label' => 'Constantes']],
            'lignes' => $p->fiches()->latest('dateCreation')->limit($limite)->get()->map(fn ($f) => ['id' => $f->id, 'date' => $f->dateCreation, 'numero' => $f->numF, 'constantes' => $constantes($f)]),
        ]);

        Extensions::ajouter('tableau', 'soins', fn () => ['stats' => ['consultations' => Consultation::count()]]);
        Extensions::ajouter('recherche', 'consultations', fn (string $terme, $user) => ! $user->hasAnyRole(self::ROLES) ? null
            : Consultation::where(fn ($q) => $q->whereLike('nomComplet', "%{$terme}%")->orWhereLike('numF', "%{$terme}%"))->take(5)->get()->map(fn ($c) => [
                'id' => $c->id, 'type' => 'Consultation', 'title' => $c->nomComplet, 'subtitle' => "Fiche No: {$c->numF}", 'url' => route('consultations.edit', $c),
            ])->all());
        Extensions::ajouter('rapport.activite', 'soins', fn ($debut, $fin) => [
            'Consultations' => Consultation::whereBetween('dateCreation', [$debut->toDateString(), $fin->toDateString()])->count(),
            'Ordonnances' => Ordonnance::whereBetween('datedes', [$debut->toDateString(), $fin->toDateString()])->count(),
        ]);
    }
}
