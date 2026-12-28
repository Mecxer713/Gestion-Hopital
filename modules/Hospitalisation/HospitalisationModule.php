<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Hospitalisation;

use App\Modules\Extensions;
use App\Modules\Module;
use Illuminate\Support\Carbon;
use Modules\Facturation\FacturationModule;
use Modules\Hospitalisation\Fhir\SejourFhir;
use Modules\Hospitalisation\Models\Chambre;
use Modules\Hospitalisation\Models\Hebergement;
use Modules\Hospitalisation\Services\HebergementService;
use Modules\Patients\Models\Patient;
use Modules\Patients\PatientsModule;
use Modules\Soins\SoinsModule;

class HospitalisationModule extends Module
{
    public static function description(): string
    {
        return 'Chambres, admissions, transferts, sorties et facturation du séjour.';
    }

    public static function dependances(): array
    {
        return [PatientsModule::class, SoinsModule::class, FacturationModule::class];
    }

    public static function droits(): array
    {
        return [
            'CHAMBRES' => [
                'libelle' => 'Chambres et lits',
                'actions' => ['READ' => 'Consulter', 'CREATE' => 'Créer', 'UPDATE' => 'Modifier', 'DELETE' => 'Supprimer'],
                'roles' => ['SuperAdmin' => 'READ', 'Directeur médical' => 'READ', 'Médecin' => 'READ', 'Infirmier' => 'READ CREATE UPDATE', 'Réceptionniste' => 'READ', 'Comptable' => 'READ'],
            ],
            'HEBERGEMENTS' => [
                'libelle' => 'Hospitalisations',
                'actions' => ['READ' => 'Consulter', 'CREATE' => 'Admettre', 'UPDATE' => 'Modifier et transférer', 'DISCHARGE' => 'Enregistrer la sortie', 'BILL' => 'Facturer le séjour', 'DELETE' => 'Supprimer'],
                'roles' => ['SuperAdmin' => 'READ', 'Directeur médical' => 'READ', 'Médecin' => 'READ UPDATE DISCHARGE', 'Infirmier' => 'READ CREATE UPDATE DISCHARGE', 'Réceptionniste' => 'READ CREATE UPDATE DISCHARGE', 'Comptable' => 'READ BILL'],
            ],
        ];
    }

    public static function menu(): array
    {
        return [
            ['section' => 'hospitalization', 'nom' => 'rooms', 'route' => 'chambres.index', 'icone' => 'BedDouble', 'couleur' => 'text-cyan-500', 'ordre' => 200],
            ['section' => 'hospitalization', 'nom' => 'hospitalizations', 'route' => 'hebergements.index', 'icone' => 'BedDouble', 'couleur' => 'text-teal-500', 'ordre' => 201],
        ];
    }

    protected function demarrer(): void
    {
        Extensions::ajouter('fhir', 'Encounter:sejour', fn () => new SejourFhir);

        Patient::resolveRelationUsing('hebergements', fn (Patient $p) => $p->hasMany(Hebergement::class));
        Extensions::ajouter('compte.provisoire', 'hospitalisation', fn (Patient $p) => $p->hebergements()->enCours()->get()->flatMap(fn (Hebergement $h) => app(HebergementService::class)->provisoire($h))->all());
        Extensions::ajouter('service.patients', 'hospitalisation', fn (int $service) => Hebergement::enCours()->whereHas('chambre', fn ($q) => $q->where('service_id', $service))->pluck('patient_id')->all());
        // Le patient hospitalisé dépend du service de sa chambre.
        Extensions::ajouter('patient.rattache', 'hospitalisation', fn ($user, Patient $p, array $services) => $p->hebergements()->enCours()
            ->whereHas('chambre', fn ($q) => $q->whereIn('service_id', $services))->exists());
        Extensions::ajouter('patient.rattachements', 'hebergements', fn () => [Hebergement::class, 'patient_id']);
        Extensions::ajouter('patient.fusion.refus', 'hospitalisation', fn (Patient $a, Patient $b) => $a->hebergements()->enCours()->exists() && $b->hebergements()->enCours()->exists()
            ? 'Les deux dossiers ont un séjour en cours. Enregistrez d\'abord une sortie.' : null);
        Extensions::ajouter('patient.dossier', 'hebergements', fn (Patient $p, $user, ?int $limite = 50) => ! $user->can('HEBERGEMENTS:READ') ? null : [
            'titre' => 'Séjours', 'ordre' => 50,
            'colonnes' => [['key' => 'entree', 'label' => 'Entrée', 'type' => 'date'], ['key' => 'sortie', 'label' => 'Sortie', 'type' => 'date', 'vide' => 'Présent'], ['key' => 'issue', 'label' => 'Issue'], ['key' => 'numero', 'label' => 'Chambre'], ['key' => 'motif', 'label' => 'Motif']],
            'lignes' => $p->hebergements()->latest('dateCreation')->limit($limite)->get()->map(fn ($h) => ['id' => $h->id, 'entree' => $h->dateCreation, 'sortie' => $h->dateSortie, 'issue' => $h->issue, 'numero' => $h->numero, 'motif' => $user->can('DMI:READ') || $user->can('HEBERGEMENTS:CREATE') ? $h->motif : null]),
        ]);
        Extensions::ajouter('tableau', 'hospitalisation', fn (array $mois, $user) => ! $user->can('CHAMBRES:READ') ? null : ['stats' => ['lits_total' => (int) Chambre::sum('capacite'), 'lits_occupes' => Hebergement::enCours()->count()]]);
        Extensions::ajouter('rapport.activite', 'hospitalisation', fn ($debut, $fin) => [
            'Admissions' => Hebergement::whereBetween('dateCreation', [$debut->toDateString(), $fin->toDateString()])->count(),
            'Sorties' => Hebergement::whereBetween('dateSortie', [$debut->toDateString(), $fin->toDateString()])->count(),
        ]);
        Extensions::ajouter('rapport.sanitaire', 'hospitalisation', function ($debut, $fin) {
            $jours = [$debut->toDateString(), $fin->toDateString()];
            $issues = Hebergement::whereBetween('dateSortie', $jours)->toBase()->selectRaw('issue, count(*) as total')->groupBy('issue')->pluck('total', 'issue');

            return ['Hospitalisation' => [
                'Admissions' => Hebergement::whereBetween('dateCreation', $jours)->count(),
                'Sorties' => (int) $issues->sum(),
                ...collect(Hebergement::ISSUES)->mapWithKeys(fn ($i) => ["Issue : {$i}" => (int) ($issues[$i] ?? 0)]),
                'Issue non précisée' => (int) ($issues[''] ?? 0),
            ]];
        });
        Extensions::ajouter('rapport.occupation', 'hospitalisation', $this->occupation(...));
    }

    /** Nuits occupées sur nuits possibles, avec le nombre de lits actuel. */
    private function occupation(Carbon $debut, Carbon $fin): array
    {
        $limite = $fin->copy()->addDay()->startOfDay()->min(Carbon::tomorrow());
        $nuits = max(0, (int) $debut->diffInDays($limite));

        $occupees = $nuits === 0 ? 0 : Hebergement::where('dateCreation', '<', $limite->toDateString())
            ->where(fn ($q) => $q->whereNull('dateSortie')->orWhere('dateSortie', '>', $debut->toDateString()))
            ->get(['id', 'dateCreation', 'dateSortie'])
            ->sum(function (Hebergement $sejour) use ($debut, $limite) {
                $entree = Carbon::parse($sejour->dateCreation)->max($debut);
                $sortie = $sejour->dateSortie ? Carbon::parse($sejour->dateSortie)->min($limite) : $limite;

                return max(0, (int) $entree->diffInDays($sortie));
            });

        $lits = (int) Chambre::sum('capacite');
        $possibles = $lits * $nuits;

        return ['lits' => $lits, 'nuits_occupees' => $occupees, 'nuits_possibles' => $possibles, 'taux' => $possibles ? round(100 * $occupees / $possibles, 1) : null];
    }
}
