<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Administration\Imports;

use App\Support\Import;
use App\Support\Listes;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Modules\Administration\Services\OptionsListe;

/** Ajoute des options aux listes de choix. */
class ListesImport extends Import
{
    public function __construct(private Listes $listes, private OptionsListe $options) {}

    public function nom(): string
    {
        return 'options des listes de choix';
    }

    public function colonnes(): array
    {
        return ['liste' => ['Liste', 'Types de contrat'], 'valeur' => ['Option', 'Mission de courte durée']];
    }

    public function preparer(array $ligne): array
    {
        $code = collect($this->listes->catalogue())->search(fn (array $l) => Str::slug($l['libelle']) === Str::slug((string) $ligne['liste']));

        return ['liste' => $code ?: $ligne['liste']] + $ligne;
    }

    public function regles(array $ligne): array
    {
        $codes = array_keys($this->listes->catalogue());

        return ['liste' => ['required', Rule::in($codes)], ...(in_array($ligne['liste'], $codes, true) ? $this->options->regles($ligne['liste']) : ['valeur' => 'required'])];
    }

    public function enregistrer(array $ligne): void
    {
        $this->listes->ajouter($ligne['liste'], $ligne['valeur']);
    }
}
