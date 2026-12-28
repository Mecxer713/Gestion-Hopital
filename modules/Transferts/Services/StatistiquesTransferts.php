<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Transferts\Services;

use App\Modules\Statistiques;
use App\Support\Graphique;
use App\Support\Periode;
use App\Support\Tenant;
use Illuminate\Database\Eloquent\Builder;
use Modules\Transferts\Models\Transfert;

class StatistiquesTransferts extends Statistiques
{
    public function titre(): string
    {
        return 'Transferts entre hôpitaux';
    }

    public function aide(): string
    {
        return 'Dossiers envoyés et reçus.';
    }

    public function droit(): string
    {
        return 'TRANSFERTS:READ';
    }

    public function chiffres(Periode $periode): array
    {
        $envoyes = $periode->filtrer($this->envoyes(), 'created_at');
        $total = (clone $envoyes)->count();

        return [
            'Envoyés' => $this->nombre($total),
            'Reçus' => $this->nombre($periode->filtrer($this->recus(), 'created_at')->count()),
            'Envois urgents' => $this->taux((clone $envoyes)->where('urgent', true)->count(), $total),
            'Envois acceptés' => $this->taux((clone $envoyes)->where('statut', Transfert::ACCEPTE)->count(), $total),
        ];
    }

    public function graphiques(Periode $periode): array
    {
        $envoyes = $periode->filtrer($this->envoyes(), 'transferts.created_at');

        return [
            Graphique::barres('Transferts', $periode->etiquettes(), ['Envoyés' => $periode->serie($this->envoyes(), 'created_at'), 'Reçus' => $periode->serie($this->recus(), 'created_at')]),
            Graphique::classement('Hôpitaux de destination', $this->parValeur((clone $envoyes)->join('proprietaites', 'proprietaites.id', '=', 'transferts.destination_id'), 'proprietaites.nom_firme')),
            Graphique::parts('Réponse aux envois', $this->parValeur($envoyes, 'statut', [Transfert::ENVOYE, Transfert::ACCEPTE, Transfert::REFUSE])),
        ];
    }

    private function envoyes(): Builder
    {
        return Transfert::where('transferts.proprietaite_id', Tenant::id())->where('transferts.statut', '!=', Transfert::ANNULE);
    }

    private function recus(): Builder
    {
        return Transfert::where('transferts.destination_id', Tenant::id())->where('transferts.statut', '!=', Transfert::ANNULE);
    }
}
