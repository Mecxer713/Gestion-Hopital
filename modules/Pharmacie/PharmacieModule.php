<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Pharmacie;

use App\Modules\Extensions;
use App\Modules\Module;
use Modules\Facturation\FacturationModule;
use Modules\Facturation\Models\Facture;
use Modules\Pharmacie\Models\Delivrance;
use Modules\Soins\Models\Ordonnance;
use Modules\Soins\SoinsModule;
use Modules\Stock\StockModule;

class PharmacieModule extends Module
{
    public static function description(): string
    {
        return 'Délivrance des ordonnances : sortie du stock et facture prête pour la caisse.';
    }

    public static function dependances(): array
    {
        return [SoinsModule::class, StockModule::class, FacturationModule::class];
    }

    public static function droits(): array
    {
        return [
            'DELIVRANCES' => [
                'libelle' => 'Délivrance des ordonnances', 'clinique' => true,
                'actions' => ['READ' => 'Consulter', 'VALIDATE' => 'Délivrer', 'DELETE' => 'Annuler une délivrance'],
                'roles' => ['Directeur médical' => 'READ', 'Pharmacien' => 'READ VALIDATE DELETE'],
            ],
        ];
    }

    public static function menu(): array
    {
        return [[
            'section' => 'administration', 'nom' => 'dispensing', 'route' => 'delivrances.index', 'icone' => 'PackageCheck', 'couleur' => 'text-rose-500', 'ordre' => 360,
        ]];
    }

    protected function demarrer(): void
    {
        Ordonnance::resolveRelationUsing('delivrances', fn (Ordonnance $o) => $o->hasMany(Delivrance::class)->latest('id'));

        // Dès qu'un médicament est sorti du stock, l'ordonnance et la facture ne changent plus seules.
        Extensions::ajouter('ordonnance.verrou', 'pharmacie', fn (Ordonnance $o) => Delivrance::where('ordonnance_id', $o->id)->whereNull('annulee_le')->exists()
            ? 'Des médicaments de cette ordonnance sont déjà délivrés. Faites une nouvelle ordonnance.' : null);
        Extensions::ajouter('facture.verrou', 'pharmacie', fn (Facture $f) => Delivrance::where('facture_id', $f->id)->whereNull('annulee_le')->exists()
            ? 'Cette facture vient de la pharmacie : annulez la délivrance pour remettre les médicaments en stock.' : null);
    }
}
