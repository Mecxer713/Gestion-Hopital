<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Formulaires;

use App\Modules\Extensions;
use App\Modules\Module;
use App\Support\Tenant;
use Modules\Formulaires\Http\FichePatientController;
use Modules\Formulaires\Models\FichePatient;
use Modules\Formulaires\Models\Formulaire;
use Modules\Patients\Models\Patient;
use Modules\Patients\PatientsModule;

class FormulairesModule extends Module
{
    public static function description(): string
    {
        return 'Fiches patient standard, que chaque hôpital adapte ou complète avec les siennes, et champs ajoutés au dossier du patient.';
    }

    public static function dependances(): array
    {
        return [PatientsModule::class];
    }

    public static function droits(): array
    {
        return [
            'FORMULAIRES' => [
                'libelle' => 'Modèles de fiches',
                'actions' => ['READ' => 'Consulter', 'CREATE' => 'Créer', 'UPDATE' => 'Modifier', 'DELETE' => 'Supprimer'],
                'roles' => ['Directeur médical' => 'READ CREATE UPDATE DELETE'],
            ],
            'FICHES_PATIENT' => [
                'libelle' => 'Fiches remplies pour un patient', 'clinique' => true, 'sauf_admin' => 'VALIDATE AMEND',
                'actions' => ['READ' => 'Consulter', 'CREATE' => 'Remplir', 'UPDATE' => 'Modifier un brouillon', 'DELETE' => 'Supprimer un brouillon', 'VALIDATE' => 'Valider et signer', 'AMEND' => 'Ajouter un avenant', 'PRINT' => 'Imprimer'],
                'roles' => [
                    'Directeur médical' => 'READ PRINT', 'Médecin' => 'READ CREATE UPDATE DELETE VALIDATE AMEND PRINT', 'Infirmier' => 'READ CREATE UPDATE DELETE VALIDATE AMEND PRINT',
                    'Réceptionniste' => 'READ CREATE UPDATE PRINT',
                ],
            ],
        ];
    }

    public static function menu(): array
    {
        return [['section' => 'administration', 'nom' => 'forms', 'route' => 'formulaires.index', 'icone' => 'ClipboardPen', 'couleur' => 'text-fuchsia-500', 'ordre' => 390]];
    }

    protected function demarrer(): void
    {
        Extensions::ajouter('patient.champs', 'formulaires', fn () => Formulaire::where('cle', Formulaire::DOSSIER)->where('proprietaite_id', Tenant::id())->first()?->champs ?? []);
        Extensions::ajouter('patient.rattachements', 'fiches_patient', fn () => [FichePatient::class, 'patient_id']);
        Extensions::ajouter('patient.dossier', 'fiches_patient', fn (Patient $p, $user, ?int $limite = 50) => ! $user->can('FICHES_PATIENT:READ') ? null : [
            'titre' => 'Fiches remplies', 'ordre' => 15, 'action' => ['texte' => 'Remplir une fiche', 'url' => route('fiches-patient.choisir', $p), 'entete' => true],
            'colonnes' => [['key' => 'date', 'label' => 'Date', 'type' => 'dateHeure'], ['key' => 'lien', 'label' => 'Fiche', 'type' => 'lien'], ['key' => 'par', 'label' => 'Remplie par'], ['key' => 'etat', 'label' => 'État']],
            'lignes' => FichePatient::with('user:id,name')->visiblesPar($user)->where('patient_id', $p->id)->latest('id')->limit($limite)->get()->map(fn (FichePatient $f) => [
                'id' => $f->id, 'date' => $f->created_at->format('Y-m-d H:i'), 'par' => $f->user?->name, 'etat' => $f->estValide() ? 'Validée' : 'Brouillon',
                'lien' => ['texte' => $f->titre, 'url' => route('fiches-patient.show', $f)],
            ]),
        ]);
        Extensions::ajouter('documents', 'fiche', fn () => ['titre' => 'Fiche patient', 'module' => 'Formulaires', 'droit' => 'FICHES_PATIENT:PRINT', 'url' => fn (int $id) => route('fiches-patient.pdf', $id),
            'pdf' => fn (int $id) => app(FichePatientController::class)->pdf(request(), FichePatient::findOrFail($id)), 'patient' => fn (int $id) => FichePatient::findOrFail($id)->patient]);
    }
}
