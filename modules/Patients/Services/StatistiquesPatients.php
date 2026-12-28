<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Patients\Services;

use App\Modules\Statistiques;
use App\Support\Graphique;
use App\Support\Periode;
use Modules\Patients\Models\Patient;

class StatistiquesPatients extends Statistiques
{
    public function titre(): string
    {
        return 'Patients enregistrés';
    }

    public function aide(): string
    {
        return 'Nouveaux dossiers, âge et sexe.';
    }

    public function droit(): string
    {
        return 'PATIENTS:READ';
    }

    public function chiffres(Periode $periode): array
    {
        $sexes = $this->parValeur($periode->filtrer(Patient::query(), 'created_at'), 'sexe', ['F', 'M']);

        return [
            'Nouveaux dossiers' => $this->nombre(array_sum($sexes)),
            'Femmes' => $this->nombre($sexes['F']),
            'Hommes' => $this->nombre($sexes['M']),
        ];
    }

    public function etat(): array
    {
        return ['Dossiers au total' => $this->nombre(Patient::count())];
    }

    public function graphiques(Periode $periode): array
    {
        $nouveaux = $periode->filtrer(Patient::query(), 'created_at');

        return [
            Graphique::barres('Nouveaux dossiers', $periode->etiquettes(), ['Dossiers' => $periode->serie(Patient::query(), 'created_at')]),
            $this->ages($periode),
            Graphique::parts('Type de patient', $this->parValeur($nouveaux, 'type_pat', ['Privé', 'Abonné'])),
        ];
    }

    public function tableauDeBord(Periode $periode): array
    {
        return [$this->ages($periode)];
    }

    private function ages(Periode $periode): array
    {
        return $this->parAge('Nouveaux patients par âge et sexe', $periode->filtrer(Patient::query(), 'created_at'), 'created_at', 'id');
    }
}
