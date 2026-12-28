<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Stock\Services;

use App\Modules\Statistiques;
use App\Support\Graphique;
use App\Support\Periode;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Modules\Stock\Models\LotProduit;
use Modules\Stock\Models\MouvementStock;
use Modules\Stock\Models\Produit;

class StatistiquesStock extends Statistiques
{
    public function titre(): string
    {
        return 'Stock de la pharmacie';
    }

    public function aide(): string
    {
        return 'Ruptures, péremptions et mouvements.';
    }

    public function droit(): string
    {
        return 'PRODUITS:READ';
    }

    public function partie(): string
    {
        return 'Examens et pharmacie';
    }

    /** Les correctifs d'inventaire ne sont ni des achats ni de la consommation. */
    private const SORTIES = ['Délivrance', 'Sortie interne'];

    public function chiffres(Periode $periode): array
    {
        $mouvements = $periode->filtrer(MouvementStock::query(), 'created_at');

        return [
            'Unités entrées' => $this->nombre((int) (clone $mouvements)->where('type', 'Entrée')->sum('quantite')),
            'Unités sorties' => $this->nombre(-(int) (clone $mouvements)->whereIn('type', self::SORTIES)->sum('quantite')),
        ];
    }

    public function etat(): array
    {
        $niveaux = $this->niveaux();

        return [
            'Produits en rupture' => $this->nombre($niveaux['En rupture']),
            'Produits sous le seuil' => $this->nombre($niveaux['Sous le seuil']),
            'Lots périmés en stock' => $this->nombre($this->lots()->where('date_peremption', '<', today()->toDateString())->count()),
            'Lots qui périment dans les 90 jours' => $this->nombre($this->bientotPerimes()->count()),
        ];
    }

    public function graphiques(Periode $periode): array
    {
        $sorties = $periode->filtrer(MouvementStock::query(), 'mouvements_stock.created_at')->whereIn('type', self::SORTIES)->join('produits', 'produits.id', '=', 'mouvements_stock.produit_id');

        return [
            $this->niveauDuStock(),
            Graphique::barres('Entrées et sorties', $periode->etiquettes(), [
                'Entrées' => $periode->serie(MouvementStock::where('type', 'Entrée'), 'created_at', 'sum(quantite)'),
                'Sorties' => $periode->serie(MouvementStock::whereIn('type', self::SORTIES), 'created_at', '-sum(quantite)'),
            ], 'En unités, hors corrections d\'inventaire.'),
            Graphique::classement('Produits les plus consommés', $this->parValeur($sorties, 'produits.designation_prod', mesure: '-sum(mouvements_stock.quantite)'), 'Délivrances et sorties internes.', '', 'Unités'),
        ];
    }

    public function tableaux(Periode $periode): array
    {
        return [
            [
                'titre' => 'Produits à commander aujourd\'hui',
                'colonnes' => [['key' => 'produit', 'label' => 'Produit'], ['key' => 'quantite', 'label' => 'En stock', 'droite' => true], ['key' => 'seuil', 'label' => 'Seuil', 'droite' => true]],
                'lignes' => $this->produits()->filter(fn (Produit $p) => (int) $p->quantite <= (int) $p->seuil_min)->sortBy(fn (Produit $p) => (int) $p->quantite)->take(100)
                    ->map(fn (Produit $p) => ['produit' => $p->designation_prod, 'quantite' => (int) $p->quantite, 'seuil' => (int) $p->seuil_min])->values()->all(),
            ],
            [
                'titre' => 'Lots qui périment dans les 90 jours',
                'colonnes' => [['key' => 'produit', 'label' => 'Produit'], ['key' => 'lot', 'label' => 'Lot'], ['key' => 'date', 'label' => 'Péremption'], ['key' => 'quantite', 'label' => 'Quantité', 'droite' => true]],
                'lignes' => $this->bientotPerimes()->with('produit:id,designation_prod')->orderBy('date_peremption')->limit(100)->get()
                    ->map(fn (LotProduit $l) => ['produit' => $l->produit?->designation_prod, 'lot' => $l->numero_lot, 'date' => $l->date_peremption->format('d/m/Y'), 'quantite' => $l->quantite])->all(),
            ],
        ];
    }

    public function tableauDeBord(Periode $periode): array
    {
        return [$this->niveauDuStock()];
    }

    private function niveauDuStock(): array
    {
        return Graphique::parts('État du stock', $this->niveaux(), 'Nombre de produits aujourd\'hui.');
    }

    /** Quantités et seuils sont stockés en texte : la comparaison se fait en PHP. */
    private function niveaux(): array
    {
        $niveaux = ['Suffisant' => 0, 'Sous le seuil' => 0, 'En rupture' => 0];
        foreach ($this->produits() as $p) {
            $niveaux[(int) $p->quantite <= 0 ? 'En rupture' : ((int) $p->quantite <= (int) $p->seuil_min ? 'Sous le seuil' : 'Suffisant')]++;
        }

        return $niveaux;
    }

    private function produits(): Collection
    {
        return Produit::get(['id', 'designation_prod', 'quantite', 'seuil_min']);
    }

    private function lots(): Builder
    {
        return LotProduit::where('quantite', '>', 0)->whereNotNull('date_peremption');
    }

    private function bientotPerimes(): Builder
    {
        return $this->lots()->where('date_peremption', '>=', today()->toDateString())->where('date_peremption', '<', today()->addDays(91)->toDateString());
    }
}
