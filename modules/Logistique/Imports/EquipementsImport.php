<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Logistique\Imports;

use App\Models\Service;
use App\Support\Import;
use Modules\Logistique\Http\EquipementController;

/** Équipements depuis Excel. */
class EquipementsImport extends Import
{
    public function __construct(private EquipementController $equipements) {}

    public function nom(): string
    {
        return 'équipements';
    }

    public function colonnes(): array
    {
        return [
            'code' => ['Code', 'EQ-001'], 'nom' => ['Équipement', 'Concentrateur d\'oxygène'], 'categorie' => ['Catégorie', 'Biomédical'], 'marque' => ['Marque', null], 'modele' => ['Modèle', null], 'numero_serie' => ['N° de série', null],
            'service_id' => ['Service', Service::orderBy('nom')->value('nom')], 'acquis_le:date' => ['Acquis le', now()->format('d/m/Y')], 'garantie_fin:date' => ['Fin de garantie', null], 'entretien_mois' => ['Entretien (mois)', 6], 'statut' => ['État', 'En service'],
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
        return EquipementController::regles();
    }

    public function enregistrer(array $ligne): void
    {
        $this->equipements->creer($ligne);
    }
}
