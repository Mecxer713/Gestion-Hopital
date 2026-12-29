<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Laboratoire\Imports;

use App\Support\Import;
use App\Support\Listes;
use Modules\Laboratoire\Models\ModeleExamen;

/** Modèles d'examens depuis Excel : une ligne par paramètre, le nom du modèle se répète. */
class ModelesImport extends Import
{
    public function nom(): string
    {
        return 'paramètres de modèles d\'examens';
    }

    public function colonnes(): array
    {
        return [
            'nom' => ['Modèle', 'Hémogramme'], 'type_examen' => ['Type', 'Hématologie'], 'parametre' => ['Paramètre', 'Hémoglobine'], 'unite' => ['Unité', 'g/dL'],
            'valeur_min:nombre' => ['Minimum', null], 'valeur_max:nombre' => ['Maximum', null], 'valeur_reference' => ['Référence en texte', 'Selon votre laboratoire'],
        ];
    }

    public function regles(array $ligne): array
    {
        return [
            'nom' => 'required|string|max:255', 'type_examen' => ['required', Listes::regle('laboratoire.types')], 'parametre' => 'required|string|max:255', 'unite' => 'nullable|string|max:255',
            'valeur_min' => 'nullable|numeric|between:-999999999,999999999', 'valeur_max' => ['nullable', 'numeric', 'between:-999999999,999999999', ...($ligne['valeur_min'] === null ? [] : ['gte:valeur_min'])], 'valeur_reference' => 'nullable|string|max:255',
        ];
    }

    /** Un paramètre déjà présent dans le modèle est mis à jour, un nouveau s'y ajoute. */
    public function enregistrer(array $ligne): void
    {
        $modele = ModeleExamen::firstOrCreate(['nom' => $ligne['nom']], ['type_examen' => $ligne['type_examen']]);
        $modele->parametres()->updateOrCreate(['parametre' => $ligne['parametre']], array_intersect_key($ligne, array_flip(['unite', 'valeur_min', 'valeur_max', 'valeur_reference'])));
    }
}
