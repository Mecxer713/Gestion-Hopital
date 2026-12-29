<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Administration\Imports;

use App\Models\Service;
use App\Support\Import;
use Modules\Administration\Http\ServiceController;

/** Services de l'hôpital depuis Excel. Le personnel s'affecte ensuite à l'écran. */
class ServicesImport extends Import
{
    public function nom(): string
    {
        return 'services';
    }

    public function colonnes(): array
    {
        return ['nom' => ['Service', 'Pédiatrie'], 'type' => ['Type', 'Clinique'], 'actif:ouinon' => ['Ouvert', 'Oui']];
    }

    public function preparer(array $ligne): array
    {
        return ['actif' => $ligne['actif'] ?? true] + $ligne;
    }

    public function regles(array $ligne): array
    {
        return ServiceController::regles();
    }

    public function enregistrer(array $ligne): void
    {
        Service::create($ligne);
    }
}
