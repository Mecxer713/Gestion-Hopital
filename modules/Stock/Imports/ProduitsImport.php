<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Stock\Imports;

use App\Support\Import;
use Modules\Stock\Http\Requests\StoreProduitRequest;
use Modules\Stock\Models\Produit;

/** Produits depuis Excel. La quantité devient le premier lot, comme dans le formulaire. */
class ProduitsImport extends Import
{
    public function nom(): string
    {
        return 'produits';
    }

    public function colonnes(): array
    {
        return [
            'id_prod' => ['Code', 'MED-001'], 'designation_prod' => ['Désignation', 'Paracétamol 500 mg'], 'nature' => ['Nature', 'Médicament'], 'unite_mesure' => ['Unité de mesure', 'Pièce'],
            'prix_unitaire:nombre' => ['Prix unitaire', 0.5], 'quantite:nombre' => ['Quantité', 100], 'seuil_min:nombre' => ['Seuil minimum', 20], 'seuil_max:nombre' => ['Seuil maximum', 500],
            'date_expiration:date' => ['Péremption', now()->addYears(2)->format('d/m/Y')], 'nom_fournisseur' => ['Fournisseur', 'Pharma Plus'], 'localisation' => ['Emplacement', 'Étagère A'],
        ];
    }

    public function regles(array $ligne): array
    {
        return (new StoreProduitRequest)->rules();
    }

    public function enregistrer(array $ligne): void
    {
        Produit::create($ligne);
    }
}
