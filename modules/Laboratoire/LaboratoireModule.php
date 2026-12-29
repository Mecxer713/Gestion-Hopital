<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Laboratoire;

use App\Support\Listes;
use App\Modules\Extensions;
use App\Modules\Module;
use App\Support\Etiquette;
use Modules\Laboratoire\Fhir\ExamenFhir;
use Modules\Laboratoire\Fhir\ResultatFhir;
use Modules\Laboratoire\Http\LaboController;
use Modules\Laboratoire\Models\ExamenLabo;
use Modules\Laboratoire\Models\ModeleExamen;
use Modules\Laboratoire\Portail\ExamenPortail;
use Modules\Laboratoire\Services\StatistiquesLaboratoire;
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
                'actions' => ['READ' => 'Consulter', 'CREATE' => 'Demander', 'SAMPLE' => 'Enregistrer le prélèvement', 'UPDATE' => 'Saisir les résultats', 'VALIDATE' => 'Valider les résultats', 'AMEND' => 'Ajouter un avenant', 'DELETE' => 'Supprimer', 'PRINT' => 'Imprimer', 'EXPORT' => 'Exporter en Excel'],
                'roles' => ['Directeur médical' => 'READ PRINT EXPORT', 'Médecin' => 'READ CREATE PRINT', 'Infirmier' => 'READ SAMPLE', 'Technicien de laboratoire' => 'READ SAMPLE UPDATE VALIDATE AMEND PRINT EXPORT'],
            ],
            'MODELES_LABO' => [
                'libelle' => 'Modèles d\'examens',
                'actions' => ['READ' => 'Consulter', 'CREATE' => 'Créer', 'UPDATE' => 'Modifier', 'DELETE' => 'Supprimer', 'EXPORT' => 'Exporter en Excel', 'IMPORT' => 'Importer depuis Excel'],
                'roles' => ['Médecin' => 'READ CREATE UPDATE DELETE', 'Technicien de laboratoire' => 'READ CREATE UPDATE DELETE EXPORT IMPORT'],
            ],
        ];
    }

    public static function listes(): array
    {
        return [
            'laboratoire.types' => ['libelle' => 'Types d\'examen de laboratoire', 'options' => ExamenLabo::TYPES],
            'laboratoire.prelevements' => ['libelle' => 'Natures de prélèvement', 'options' => ExamenLabo::PRELEVEMENTS, 'fixes' => ['Sang']],
        ];
    }

    public static function menu(): array
    {
        return [[
            'section' => 'medical', 'nom' => 'laboratory', 'route' => 'labo.index', 'icone' => 'FlaskConical', 'ordre' => 120,
        ]];
    }

    protected function demarrer(): void
    {
        Extensions::ajouter('statistiques', 'laboratoire', fn () => new StatistiquesLaboratoire);
        Extensions::ajouter('facturation.declencheurs', 'labo', fn () => [
            'labo' => 'Tout examen de laboratoire',
            ...collect(Listes::toutes('laboratoire.types'))->mapWithKeys(fn ($t) => ["labo:{$t}" => "Laboratoire : {$t}"]),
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
        Extensions::ajouter('etiquettes', 'echantillon', fn () => [
            'titre' => 'Échantillon de laboratoire', 'module' => 'Laboratoire', 'droit' => 'LABO:READ', 'largeur' => 50, 'hauteur' => 25,
            'champs' => ['num_examen' => 'N° d\'examen', 'type' => 'Examen', 'nature' => 'Prélèvement', 'preleve_le' => 'Prélevé le', 'urgent' => 'Urgent', 'nom' => 'Patient', 'num_dossier' => 'N° de dossier', 'naissance' => 'Date de naissance', 'sexe' => 'Sexe'],
            'exemple' => ['num_examen' => 'LAB-2026-00031', 'type' => 'Hématologie', 'nature' => 'Sang', 'preleve_le' => '28/12/2026 08:15', 'urgent' => 'URGENT', 'nom' => 'KABONGO Marie', 'num_dossier' => 'P-2026-00012', 'naissance' => '14/03/1990', 'sexe' => 'F'],
            'elements' => [Etiquette::texte('{nom}', 1.5, 1.5, 34, 4, 8, true), Etiquette::texte('{urgent}', 35.5, 1.5, 13, 4, 8, true, 'droite'), Etiquette::texte('{num_dossier}  {sexe}  {naissance}', 1.5, 5.5, 47, 3.5, 6.5),
                Etiquette::code('code128', '{num_examen}', 1.5, 9.5, 47, 8), Etiquette::texte('{num_examen}  {type}', 1.5, 18, 47, 3.2, 6.5), Etiquette::texte('{nature}  {preleve_le}', 1.5, 21.3, 47, 3.2, 6.5)],
            'donnees' => function (int $id) {
                $e = ExamenLabo::with('patient')->findOrFail($id);

                return [[
                'num_examen' => $e->num_examen, 'type' => $e->type_examen, 'nature' => $e->nature_prelevement, 'preleve_le' => $e->preleve_le?->format('d/m/Y H:i'), 'urgent' => $e->urgent ? 'URGENT' : '',
                'nom' => $e->patient?->nom_pat, 'num_dossier' => $e->patient?->num_dossier, 'naissance' => $e->patient?->date_naissance_estimee ? '' : $e->patient?->date_naissance?->format('d/m/Y'), 'sexe' => $e->patient?->sexe,
            ]];
            },
        ]);
        Extensions::ajouter('documents', 'labo', fn () => ['titre' => 'Compte rendu de laboratoire', 'module' => 'Laboratoire', 'droit' => 'LABO:PRINT', 'url' => fn (int $id) => route('labo.pdf', $id),
            'pdf' => fn (int $id) => app(LaboController::class)->pdf(ExamenLabo::findOrFail($id)), 'patient' => fn (int $id) => ExamenLabo::findOrFail($id)->patient]);
    }
}
