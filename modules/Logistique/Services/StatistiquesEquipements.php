<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Logistique\Services;

use App\Support\Listes;
use App\Modules\Statistiques;
use App\Support\Graphique;
use App\Support\Periode;
use Illuminate\Database\Eloquent\Builder;
use Modules\Logistique\Models\Equipement;
use Modules\Logistique\Models\Maintenance;

class StatistiquesEquipements extends Statistiques
{
    public function titre(): string
    {
        return 'Équipements et maintenance';
    }

    public function aide(): string
    {
        return 'État du matériel, pannes et entretiens.';
    }

    public function droit(): string
    {
        return 'EQUIPEMENTS:READ';
    }

    public function partie(): string
    {
        return 'Moyens';
    }

    public function chiffres(Periode $periode): array
    {
        $pannes = $periode->filtrer($this->maintenances(Maintenance::PANNE), 'created_at');

        return [
            'Pannes signalées' => $this->nombre((clone $pannes)->count()),
            'Délai moyen de réparation' => $this->nombre($this->duree($pannes, 'created_at', 'faite_le', 86400), 'jours'),
            'Entretiens faits' => $this->nombre($periode->filtrer($this->maintenances(Maintenance::ENTRETIEN), 'faite_le')->count()),
        ];
    }

    public function etat(): array
    {
        $statuts = $this->parValeur(Equipement::query(), 'statut', Listes::toutes('logistique.statuts'));

        return ['En service' => $this->nombre($statuts[Equipement::EN_SERVICE]), 'En panne' => $this->nombre($statuts[Equipement::EN_PANNE])];
    }

    public function graphiques(Periode $periode): array
    {
        return [
            Graphique::parts('État du matériel', $this->parValeur(Equipement::query(), 'statut', Listes::toutes('logistique.statuts')), 'Aujourd\'hui.'),
            Graphique::barres('Pannes et entretiens', $periode->etiquettes(), [
                'Pannes signalées' => $periode->serie($this->maintenances(Maintenance::PANNE), 'created_at'),
                'Entretiens faits' => $periode->serie($this->maintenances(Maintenance::ENTRETIEN), 'faite_le'),
            ]),
            Graphique::classement('Matériel par catégorie', $this->parValeur(Equipement::query(), 'categorie', Listes::toutes('logistique.categories')), 'Aujourd\'hui.'),
        ];
    }

    private function maintenances(string $type): Builder
    {
        return Maintenance::query()->where('type', $type);
    }
}
