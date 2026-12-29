<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Stock\Imports;

use App\Support\Import;
use App\Support\Tenant;
use Modules\Stock\Http\FournisseurController;
use Modules\Stock\Models\Fournisseur;

/** Fournisseurs depuis Excel. */
class FournisseursImport extends Import
{
    public function nom(): string
    {
        return 'fournisseurs';
    }

    public function colonnes(): array
    {
        return ['nom_four' => ['Fournisseur', 'Pharma Plus'], 'telephone' => ['Téléphone', '0990000000'], 'adresse' => ['Adresse', '12 avenue du Marché'], 'dateCreation:date' => ['Enregistré le', now()->format('d/m/Y')]];
    }

    public function preparer(array $ligne): array
    {
        return ['dateCreation' => $ligne['dateCreation'] ?? today()->toDateString()] + $ligne;
    }

    public function regles(array $ligne): array
    {
        $regles = FournisseurController::regles();

        return ['nom_four' => ['required', 'string', 'max:255', Tenant::unique('fournisseurs', 'nom_four')->withoutTrashed()]] + $regles;
    }

    public function enregistrer(array $ligne): void
    {
        Fournisseur::create($ligne);
    }
}
