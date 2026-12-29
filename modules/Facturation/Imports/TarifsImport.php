<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Facturation\Imports;

use App\Support\Devise;
use App\Support\Import;
use App\Support\Tenant;
use Modules\Facturation\Http\TarifController;
use Modules\Facturation\Models\Tarif;

/** Tarifs depuis Excel. Le déclenchement automatique et la taxe se règlent ensuite à l'écran. */
class TarifsImport extends Import
{
    public function nom(): string
    {
        return 'tarifs';
    }

    public function colonnes(): array
    {
        return [
            'libelle' => ['Prestation', 'Consultation générale'], 'categorie' => ['Service', 'Consultation'], 'prix:nombre' => ['Prix', 10],
            'devise' => ['Devise', Devise::parDefaut(Tenant::current())], 'actif:ouinon' => ['Actif', 'Oui'],
        ];
    }

    public function preparer(array $ligne): array
    {
        return ['actif' => $ligne['actif'] ?? true, 'devise' => $ligne['devise'] ?? Devise::parDefaut(Tenant::current())] + $ligne;
    }

    public function regles(array $ligne): array
    {
        return TarifController::regles($ligne['devise']);
    }

    public function enregistrer(array $ligne): void
    {
        Tarif::create($ligne);
    }
}
