<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Bloc;

use App\Support\Listes;
use App\Modules\Extensions;
use App\Modules\Module;
use Modules\Bloc\Models\Intervention;
use Modules\Bloc\Services\StatistiquesBloc;
use Modules\Patients\Models\Patient;
use Modules\Patients\PatientsModule;

class BlocModule extends Module
{
    public static function description(): string
    {
        return 'Bloc opératoire : planning des salles et des équipes, liste de contrôle de l\'OMS, suivi avant et après l\'opération.';
    }

    public static function dependances(): array
    {
        return [PatientsModule::class];
    }

    public static function droits(): array
    {
        return [
            'BLOC' => [
                'libelle' => 'Interventions au bloc', 'clinique' => true, 'sauf_admin' => 'CHECKLIST EXECUTE VALIDATE AMEND',
                'actions' => ['READ' => 'Consulter', 'CREATE' => 'Programmer', 'UPDATE' => 'Modifier et préparer', 'CHECKLIST' => 'Signer la liste de contrôle', 'EXECUTE' => 'Commencer et terminer', 'VALIDATE' => 'Signer le compte rendu', 'AMEND' => 'Ajouter un avenant', 'DELETE' => 'Annuler'],
                'roles' => ['Directeur médical' => 'READ', 'Médecin' => 'READ CREATE UPDATE CHECKLIST EXECUTE VALIDATE AMEND DELETE', 'Infirmier' => 'READ UPDATE CHECKLIST'],
            ],
            'SALLES_BLOC' => [
                'libelle' => 'Salles d\'opération',
                'actions' => ['READ' => 'Consulter', 'CREATE' => 'Créer', 'UPDATE' => 'Modifier'],
                'roles' => ['Directeur médical' => 'READ CREATE UPDATE', 'Médecin' => 'READ', 'Infirmier' => 'READ'],
            ],
        ];
    }

    public static function listes(): array
    {
        return [
            'bloc.types' => ['libelle' => 'Spécialités du bloc', 'options' => Intervention::TYPES],
            'bloc.anesthesies' => ['libelle' => 'Types d\'anesthésie', 'options' => Intervention::ANESTHESIES],
            'bloc.fonctions' => ['libelle' => 'Fonctions de l\'équipe du bloc', 'options' => Intervention::FONCTIONS],
        ];
    }

    public static function menu(): array
    {
        return [['section' => 'hospitalization', 'nom' => 'surgery', 'route' => 'bloc.index', 'icone' => 'Scissors', 'ordre' => 203]];
    }

    protected function demarrer(): void
    {
        Extensions::ajouter('statistiques', 'bloc', fn () => new StatistiquesBloc);
        $prise = fn ($debut, $fin, ?array $sauf) => Intervention::occupante($debut, $fin)->when(($sauf[0] ?? null) === 'intervention', fn ($q) => $q->whereKeyNot($sauf[1]));
        Extensions::ajouter('personne.occupee', 'bloc', fn (int $user, $debut, $fin, ?array $sauf) => ($i = $prise($debut, $fin, $sauf)->avec($user)->first())
            ? "Cette personne est au bloc à {$i->debut->format('H:i')} ({$i->numero})." : null);
        Extensions::ajouter('salle.occupee', 'bloc', fn (string $salle, $debut, $fin, ?array $sauf) => ($i = $prise($debut, $fin, $sauf)->whereHas('salle', fn ($q) => $q->whereRaw('lower(nom) = ?', [$salle]))->first())
            ? "Cette salle est prise par l'intervention {$i->numero} à {$i->debut->format('H:i')}." : null);
        // L'équipe opératoire suit son patient avant et après l'opération.
        Extensions::ajouter('patient.rattache', 'bloc', fn ($user, Patient $p) => Intervention::where('patient_id', $p->id)->where('statut', '!=', Intervention::ANNULEE)->avec($user->id)
            ->whereBetween('debut', [now()->subDays(30), now()->addDays(30)])->exists());
        Extensions::ajouter('facturation.declencheurs', 'bloc', fn () => [
            'bloc' => 'Toute intervention au bloc', ...collect(Listes::toutes('bloc.types'))->mapWithKeys(fn ($t) => ["bloc:{$t}" => "Intervention : {$t}"]),
        ]);
        Extensions::ajouter('patient.rattachements', 'interventions', fn () => [Intervention::class, 'patient_id']);
        Extensions::ajouter('patient.dossier', 'interventions', fn (Patient $p, $user, ?int $limite = 50) => ! $user->can('BLOC:READ') ? null : [
            'titre' => 'Interventions', 'ordre' => 45, 'action' => ['texte' => 'Programmer une intervention', 'url' => route('bloc.create', ['patient' => $p->id])],
            'colonnes' => [['key' => 'date', 'label' => 'Date', 'type' => 'dateHeure'], ['key' => 'lien', 'label' => 'Intervention', 'type' => 'lien'], ['key' => 'chirurgien', 'label' => 'Chirurgien'], ['key' => 'statut', 'label' => 'Statut']],
            'lignes' => Intervention::with('chirurgien:id,name')->where('patient_id', $p->id)->latest('debut')->limit($limite)->get()->map(fn (Intervention $i) => [
                'id' => $i->id, 'date' => $i->debut->format('Y-m-d H:i'), 'chirurgien' => $i->chirurgien?->name, 'statut' => $i->statut,
                'lien' => ['texte' => $i->intitule, 'url' => route('bloc.show', $i)],
            ]),
        ]);
        Extensions::ajouter('rapport.activite', 'bloc', fn ($debut, $fin) => ['Interventions au bloc' => Intervention::where('statut', Intervention::TERMINEE)->whereBetween('debut', [$debut, $fin])->count()]);
    }
}
