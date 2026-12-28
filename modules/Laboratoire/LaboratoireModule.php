<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Laboratoire;

use App\Modules\Extensions;
use App\Modules\Module;
use Modules\Laboratoire\Fhir\ExamenFhir;
use Modules\Laboratoire\Fhir\ResultatFhir;
use Modules\Laboratoire\Models\ExamenLabo;
use Modules\Laboratoire\Models\ModeleExamen;
use Modules\Laboratoire\Portail\ExamenPortail;
use Modules\Patients\Models\Patient;
use Modules\Patients\PatientsModule;

class LaboratoireModule extends Module
{
    public static function description(): string
    {
        return 'Examens, modèles d\'examens, résultats et valeurs hors norme.';
    }

    public static function dependances(): array
    {
        return [PatientsModule::class];
    }

    public static function droits(): array
    {
        return [
            'LABO' => [
                'libelle' => 'Demandes et résultats de laboratoire', 'clinique' => true, 'sauf_admin' => 'VALIDATE AMEND',
                'actions' => ['READ' => 'Consulter', 'CREATE' => 'Demander', 'SAMPLE' => 'Enregistrer le prélèvement', 'UPDATE' => 'Saisir les résultats', 'VALIDATE' => 'Valider les résultats', 'AMEND' => 'Ajouter un avenant', 'DELETE' => 'Supprimer', 'PRINT' => 'Imprimer'],
                'roles' => ['Directeur médical' => 'READ PRINT', 'Médecin' => 'READ CREATE PRINT', 'Infirmier' => 'READ SAMPLE', 'Technicien de laboratoire' => 'READ SAMPLE UPDATE VALIDATE AMEND PRINT'],
            ],
            'MODELES_LABO' => [
                'libelle' => 'Modèles d\'examens',
                'actions' => ['READ' => 'Consulter', 'CREATE' => 'Créer', 'UPDATE' => 'Modifier', 'DELETE' => 'Supprimer'],
                'roles' => ['Médecin' => 'READ CREATE UPDATE DELETE', 'Technicien de laboratoire' => 'READ CREATE UPDATE DELETE'],
            ],
        ];
    }

    public static function menu(): array
    {
        return [[
            'section' => 'medical', 'nom' => 'laboratory', 'route' => 'labo.index', 'icone' => 'FlaskConical', 'couleur' => 'text-fuchsia-500', 'ordre' => 120,
        ]];
    }

    protected function demarrer(): void
    {
        Extensions::ajouter('facturation.declencheurs', 'labo', fn () => [
            'labo' => 'Tout examen de laboratoire',
            ...collect(ExamenLabo::TYPES)->mapWithKeys(fn ($t) => ["labo:{$t}" => "Laboratoire : {$t}"]),
            ...ModeleExamen::orderBy('nom')->get(['id', 'nom'])->mapWithKeys(fn ($m) => ["labo:modele:{$m->id}" => "Laboratoire : {$m->nom}"]),
        ]);
        Extensions::ajouter('portail', 'examen', fn () => new ExamenPortail);

        Extensions::ajouter('fhir', 'DiagnosticReport:labo', fn () => new ExamenFhir);
        Extensions::ajouter('fhir', 'Observation:labo', fn () => new ResultatFhir);

        Patient::resolveRelationUsing('examens', fn (Patient $p) => $p->hasMany(ExamenLabo::class));
        Extensions::ajouter('patient.rattachements', 'examens', fn () => [ExamenLabo::class, 'patient_id']);
        Extensions::ajouter('patient.dossier', 'examens', fn (Patient $p, $user, ?int $limite = 50) => ! $user->can('LABO:READ') ? null : [
            'titre' => 'Examens', 'ordre' => 30,
            'colonnes' => [['key' => 'date', 'label' => 'Date', 'type' => 'date'], ['key' => 'lien', 'label' => 'Examen', 'type' => 'lien'], ['key' => 'resultats', 'label' => 'Résultats', 'type' => 'valeurs'], ['key' => 'statut', 'label' => 'Statut', 'type' => 'statut']],
            'lignes' => $p->examens()->with('resultats')->latest()->limit($limite)->get()->map(fn ($e) => [
                'id' => $e->id, 'date' => $e->created_at->toDateString(), 'statut' => $e->statut,
                'lien' => ['texte' => $e->type_examen, 'url' => route('labo.edit', $e)],
                // Un résultat apparaît dans le dossier une fois validé.
                'resultats' => ! $e->estValide() ? [] : $e->resultats->map(fn ($r) => ['texte' => trim("{$r->parametre} : {$r->valeur} {$r->unite}"), 'anormal' => (bool) $r->anormal]),
            ]),
        ]);
        Extensions::ajouter('rapport.activite', 'laboratoire', fn ($debut, $fin) => ['Examens de laboratoire' => ExamenLabo::whereBetween('created_at', [$debut, $fin])->count()]);
    }
}
