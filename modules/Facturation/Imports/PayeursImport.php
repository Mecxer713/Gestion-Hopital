<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Facturation\Imports;

use App\Support\Import;
use Modules\Facturation\Http\EntrepriseController;
use Modules\Patients\Models\Entreprise;

/** Payeurs depuis Excel. */
class PayeursImport extends Import
{
    public function nom(): string
    {
        return 'payeurs';
    }

    public function colonnes(): array
    {
        return [
            'nom_entrep' => ['Payeur', 'Mutuelle Espoir'], 'type' => ['Type', 'Mutuelle'], 'telephone' => ['Téléphone', '0990000000'], 'email' => ['E-mail', 'contact@exemple.org'], 'adresse' => ['Adresse', '12 avenue du Marché'],
            'taux_prise_en_charge:nombre' => ['Part prise en charge (%)', 80], 'actif:ouinon' => ['Convention active', 'Oui'],
        ];
    }

    public function preparer(array $ligne): array
    {
        return ['actif' => $ligne['actif'] ?? true] + $ligne;
    }

    public function regles(array $ligne): array
    {
        return EntrepriseController::regles();
    }

    public function enregistrer(array $ligne): void
    {
        Entreprise::create(EntrepriseController::completer($ligne));
    }
}
