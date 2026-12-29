<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Imagerie\Services;

use App\Support\Listes;
use App\Modules\Statistiques;
use App\Support\Graphique;
use App\Support\Periode;
use Modules\Imagerie\Models\DemandeImagerie;

class StatistiquesImagerie extends Statistiques
{
    public function titre(): string
    {
        return 'Imagerie médicale';
    }

    public function aide(): string
    {
        return 'Examens par type, régions examinées et délais.';
    }

    public function droit(): string
    {
        return 'IMAGERIE:READ';
    }

    public function partie(): string
    {
        return 'Examens et pharmacie';
    }

    public function chiffres(Periode $periode): array
    {
        $demandes = $periode->filtrer(DemandeImagerie::query(), 'created_at');

        return [
            'Examens demandés' => $this->nombre((clone $demandes)->count()),
            'Examens réalisés' => $this->nombre($periode->filtrer(DemandeImagerie::query(), 'realise_le')->count()),
            'Comptes rendus signés' => $this->nombre($periode->filtrer(DemandeImagerie::query(), 'interprete_le')->count()),
            'Urgents' => $this->nombre((clone $demandes)->where('urgent', true)->count()),
            'Délai moyen, de la demande au compte rendu' => $this->nombre($this->duree($demandes, 'created_at', 'interprete_le', 3600), 'h'),
        ];
    }

    public function graphiques(Periode $periode): array
    {
        $demandes = $periode->filtrer(DemandeImagerie::query(), 'created_at');

        return [
            $this->parModalite($periode),
            Graphique::classement('Régions les plus examinées', $this->parValeur($demandes, 'region')),
            Graphique::parts('État des examens', $this->parValeur($demandes, 'statut', [DemandeImagerie::DEMANDE, DemandeImagerie::REALISE, DemandeImagerie::INTERPRETE])),
        ];
    }

    public function tableauDeBord(Periode $periode): array
    {
        return [$this->parModalite($periode)];
    }

    private function parModalite(Periode $periode): array
    {
        return Graphique::empile('Examens d\'imagerie', $periode->etiquettes(), $periode->series(DemandeImagerie::query(), 'created_at', 'modalite', Listes::toutes('imagerie.modalites')), 'Par date de demande.');
    }
}
