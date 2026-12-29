<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Hospitalisation\Imports;

use App\Models\Service;
use App\Support\Import;
use Modules\Hospitalisation\Http\ChambreController;
use Modules\Hospitalisation\Models\Chambre;

/** Chambres depuis Excel. */
class ChambresImport extends Import
{
    public function nom(): string
    {
        return 'chambres';
    }

    public function colonnes(): array
    {
        return [
            'numero' => ['Numéro', 101], 'localisation' => ['Localisation', 'Pavillon A'], 'service_id' => ['Service', Service::orderBy('nom')->value('nom')],
            'capacite' => ['Lits', 2], 'prix_journalier:nombre' => ['Prix par jour', 15],
        ];
    }

    public function preparer(array $ligne): array
    {
        // Un service inconnu garde son nom : le contrôle refuse alors la ligne.
        $service = $ligne['service_id'] === null ? null : Service::where('nom', $ligne['service_id'])->value('id') ?? $ligne['service_id'];

        return ['service_id' => $service] + $ligne;
    }

    public function regles(array $ligne): array
    {
        return ChambreController::regles();
    }

    public function enregistrer(array $ligne): void
    {
        Chambre::create($ligne);
    }
}
