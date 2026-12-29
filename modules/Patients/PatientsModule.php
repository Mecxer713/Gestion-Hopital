<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Patients;

use App\Modules\Extensions;
use App\Modules\Module;
use App\Support\Etiquette;
use Modules\Patients\Fhir\PatientFhir;
use Modules\Patients\Models\Patient;
use Modules\Patients\Services\StatistiquesPatients;

class PatientsModule extends Module
{
    public static function description(): string
    {
        return 'Dossier unique du patient, recherche, doublons et entreprises de rattachement.';
    }

    public static function obligatoire(): bool
    {
        return true;
    }

    public static function droits(): array
    {
        return [
            'PATIENTS' => [
                'libelle' => 'Accueil : dossiers administratifs',
                'actions' => ['READ' => 'Consulter', 'CREATE' => 'Créer', 'UPDATE' => 'Modifier', 'DELETE' => 'Supprimer', 'EXPORT' => 'Exporter', 'MERGE' => 'Réunir des doublons', 'IMPORT' => 'Importer depuis Excel'],
                'roles' => ['SuperAdmin' => 'READ', 'Directeur médical' => 'READ', 'Médecin' => 'READ', 'Infirmier' => 'READ', 'Réceptionniste' => 'READ CREATE UPDATE', 'Comptable' => 'READ'],
            ],
            'ANTECEDENTS' => [
                'libelle' => 'Allergies, antécédents et groupe sanguin', 'clinique' => true,
                'actions' => ['READ' => 'Consulter', 'UPDATE' => 'Modifier'],
                'roles' => ['Directeur médical' => 'READ', 'Médecin' => 'READ UPDATE', 'Infirmier' => 'READ UPDATE', 'Pharmacien' => 'READ'],
            ],
        ];
    }

    public static function menu(): array
    {
        return [[
            'section' => 'patients', 'nom' => 'patients', 'route' => 'patients.index', 'icone' => 'Users', 'ordre' => 100,
        ]];
    }

    protected function demarrer(): void
    {
        Extensions::ajouter('statistiques', 'patients', fn () => new StatistiquesPatients);
        Extensions::ajouter('fhir', 'Patient:dossier', fn () => new PatientFhir);

        Extensions::ajouter('licence.patients', 'patients', fn (int $hopital) => Patient::where('proprietaite_id', $hopital)->count());

        Extensions::ajouter('tableau', 'patients', fn (array $mois, $user) => ! $user->can('PATIENTS:READ') ? null : [
            'stats' => ['patients' => Patient::count()],
            'recent_patients' => Patient::latest()->take(5)->get(),
            'chart_data' => ['patients' => Patient::where('created_at', '>=', $mois[0] . '-01')->get(['id', 'created_at'])
                ->countBy(fn (Patient $p) => $p->created_at->format('Y-m'))->all()],
        ]);

        Extensions::ajouter('recherche', 'patients', fn (string $terme, $user) => ! $user->can('PATIENTS:READ') ? null
            : Patient::where(fn ($q) => $q->whereLike('nom_pat', "%{$terme}%")->orWhereLike('tel_pat', "%{$terme}%")->orWhereLike('num_dossier', "%{$terme}%"))->take(5)->get()->map(fn (Patient $p) => [
                'id' => $p->id, 'type' => 'Patient', 'title' => $p->nom_pat,
                'subtitle' => "{$p->num_dossier} · {$p->tel_pat}", 'url' => route('patients.show', $p),
            ])->all());

        Extensions::ajouter('rapport.activite', 'patients', fn ($debut, $fin) => ['Nouveaux patients' => Patient::whereBetween('created_at', [$debut, $fin])->count()]);
        // Étiquettes du dossier. Les données médicales n'y vont que pour un soignant.
        $etiquette = fn (Patient $p) => [
            'nom' => $p->nom_pat, 'num_dossier' => $p->num_dossier, 'naissance' => $p->date_naissance_estimee ? '' : $p->date_naissance?->format('d/m/Y'), 'age' => $p->ageTexte(), 'sexe' => $p->sexe, 'telephone' => $p->tel_pat,
            'groupe' => auth()->user()?->can('ANTECEDENTS:READ') ? $p->groupe_sanguin : '', 'allergies' => auth()->user()?->can('ANTECEDENTS:READ') ? str_replace("\n", ', ', (string) $p->allergies) : '',
        ];
        $commun = [
            'module' => 'Patients', 'droit' => 'PATIENTS:READ', 'donnees' => fn (int $id) => [$etiquette(Patient::findOrFail($id))],
            'champs' => ['nom' => 'Nom', 'num_dossier' => 'N° de dossier', 'naissance' => 'Date de naissance', 'age' => 'Âge', 'sexe' => 'Sexe', 'telephone' => 'Téléphone', 'groupe' => 'Groupe sanguin', 'allergies' => 'Allergies'],
            'exemple' => ['nom' => 'KABONGO Marie', 'num_dossier' => 'P-2026-00012', 'naissance' => '14/03/1990', 'age' => '36 ans', 'sexe' => 'F', 'telephone' => '+243 810 000 000', 'groupe' => 'O+', 'allergies' => 'Pénicilline'],
        ];
        Extensions::ajouter('etiquettes', 'patient', fn () => [...$commun, 'titre' => 'Dossier du patient', 'largeur' => 62, 'hauteur' => 29, 'elements' => [
            Etiquette::texte('{nom}', 2, 2, 58, 5, 11, true), Etiquette::texte('{sexe}  {naissance}  {age}', 2, 7.5, 58, 4), Etiquette::texte('Dossier {num_dossier}', 2, 11.5, 58, 4, 8, true),
            Etiquette::code('code128', '{num_dossier}', 2, 16.5, 58, 10.5),
        ]]);
        Extensions::ajouter('etiquettes', 'bracelet', fn () => [...$commun, 'titre' => 'Bracelet du patient', 'largeur' => 150, 'hauteur' => 25, 'elements' => [
            Etiquette::code('qr', '{num_dossier}', 3, 3, 19, 19), Etiquette::texte('{nom}', 26, 3, 80, 7, 14, true), Etiquette::texte('{sexe}  {naissance}  {age}', 26, 10.5, 80, 5, 10),
            Etiquette::texte('Dossier {num_dossier}', 26, 16, 80, 5, 10), Etiquette::texte('{groupe}', 110, 3, 37, 7, 14, true, 'droite'), Etiquette::texte('{allergies}', 110, 11, 37, 11, 8, true, 'droite'),
        ]]);
    }
}
