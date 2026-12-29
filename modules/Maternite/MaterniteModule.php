<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Maternite;

use Modules\Maternite\Models\Accouchement;
use Modules\Maternite\Models\SuiviGrossesse;
use App\Modules\Extensions;
use App\Modules\Module;
use Modules\Maternite\Models\Grossesse;
use Modules\Maternite\Models\NouveauNe;
use Modules\Maternite\Services\MaterniteService;
use Modules\Maternite\Services\StatistiquesMaternite;
use Modules\Patients\Models\Patient;
use Modules\Patients\PatientsModule;

class MaterniteModule extends Module
{
    public static function description(): string
    {
        return 'Suivi des grossesses, visites avant et après la naissance, accouchements et dossiers des nouveau-nés.';
    }

    public static function dependances(): array
    {
        return [PatientsModule::class];
    }

    public static function droits(): array
    {
        return [
            'MATERNITE' => [
                'libelle' => 'Suivi de grossesse et accouchements', 'clinique' => true, 'sauf_admin' => 'CREATE UPDATE VALIDATE',
                'actions' => ['READ' => 'Consulter', 'CREATE' => 'Créer', 'UPDATE' => 'Modifier', 'VALIDATE' => 'Enregistrer un accouchement ou clore', 'EXPORT' => 'Exporter en Excel'],
                'roles' => ['Directeur médical' => 'READ EXPORT', 'Médecin' => 'READ CREATE UPDATE VALIDATE', 'Infirmier' => 'READ CREATE UPDATE VALIDATE'],
            ],
        ];
    }

    public static function listes(): array
    {
        return [
            'maternite.albuminurie' => ['libelle' => 'Résultats d\'albuminurie', 'options' => SuiviGrossesse::ALBUMINURIE],
            'maternite.accouchements' => ['libelle' => 'Modes d\'accouchement', 'options' => Accouchement::MODES, 'fixes' => ['Voie basse', 'Césarienne']],
            'maternite.etats' => ['libelle' => 'États de la mère après l\'accouchement', 'options' => Accouchement::ETATS_MERE, 'fixes' => ['Bon', 'Décédée']],
        ];
    }

    public static function menu(): array
    {
        return [[
            'section' => 'medical', 'nom' => 'maternity', 'route' => 'maternite.index', 'icone' => 'Baby', 'ordre' => 125,
        ]];
    }

    protected function demarrer(): void
    {
        Extensions::ajouter('statistiques', 'maternite', fn () => new StatistiquesMaternite);
        Extensions::ajouter('patient.rattachements', 'grossesses', fn () => [Grossesse::class, 'patient_id']);
        Extensions::ajouter('patient.rattachements', 'nouveau_nes', fn () => [NouveauNe::class, 'patient_id']);
        Extensions::ajouter('patient.fusion.refus', 'maternite', fn (Patient $a, Patient $b) => Grossesse::whereIn('patient_id', [$a->id, $b->id])->where('statut', Grossesse::EN_COURS)->count() > 1
            ? 'Les deux dossiers ont une grossesse en cours. Terminez d\'abord un des deux suivis.' : null);
        // Prévient aussi le prescripteur et le service d'imagerie.
        Extensions::ajouter('patient.avis', 'maternite', function (Patient $p, $user) {
            $grossesse = $user->can('MATERNITE:READ') ? Grossesse::where(['patient_id' => $p->id, 'statut' => Grossesse::EN_COURS])->first() : null;

            return $grossesse ? ['texte' => "Grossesse en cours, {$grossesse->age()}, terme prévu le {$grossesse->terme_prevu->format('d/m/Y')}.", 'url' => route('maternite.show', $grossesse), 'action' => 'Voir le suivi'] : null;
        });
        Extensions::ajouter('patient.dossier', 'grossesses', function (Patient $p, $user, ?int $limite = 50) {
            if (! $user->can('MATERNITE:READ') || $p->sexe !== 'F') {
                return null;
            }

            return [
                'titre' => 'Grossesses', 'ordre' => 25, 'action' => ['texte' => 'Ouvrir un suivi', 'url' => route('maternite.create', ['patient' => $p->id])],
                'colonnes' => [['key' => 'lien', 'label' => 'Terme prévu', 'type' => 'lien'], ['key' => 'statut', 'label' => 'Statut', 'type' => 'statut'], ['key' => 'accouchement', 'label' => 'Accouchement'], ['key' => 'risques', 'label' => 'Risques']],
                'lignes' => Grossesse::with('accouchement')->where('patient_id', $p->id)->latest('terme_prevu')->limit($limite)->get()->map(fn (Grossesse $g) => [
                    'id' => $g->id, 'statut' => $g->statut, 'risques' => $g->risques, 'accouchement' => $g->accouchement ? "{$g->accouchement->date->format('d/m/Y')}, {$g->accouchement->mode}" : '',
                    'lien' => ['texte' => $g->terme_prevu->format('d/m/Y'), 'url' => route('maternite.show', $g)],
                ]),
            ];
        });
        Extensions::ajouter('rapport.activite', 'maternite', fn ($debut, $fin) => ['Accouchements' => app(MaterniteService::class)->indicateurs($debut, $fin)['Maternité']['Accouchements']]);
        Extensions::ajouter('rapport.sanitaire', 'maternite', fn ($debut, $fin) => app(MaterniteService::class)->indicateurs($debut, $fin));
    }
}
