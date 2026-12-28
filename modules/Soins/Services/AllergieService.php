<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Soins\Services;

use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Patients\Models\Patient;

/**
 * Compare les allergies du dossier au nom des médicaments. C'est une aide : elle ne
 * connaît que les noms et quelques familles courantes, pas la composition des produits.
 */
class AllergieService
{
    /** Allergie => noms ou terminaisons de la même famille. */
    private const FAMILLES = [
        'penicilline' => ['cilline', 'amoxi', 'augmentin', 'clamoxyl'],
        'sulfamide' => ['sulfa', 'cotrimoxazole', 'bactrim'],
        'aspirine' => ['acetylsalicyl', 'aspegic', 'ibuprofene', 'diclofenac', 'ketoprofene', 'naproxene'],
        'ains' => ['aspirine', 'acetylsalicyl', 'ibuprofene', 'diclofenac', 'ketoprofene', 'naproxene'],
    ];

    private const MOTS_VIDES = ['allergie', 'allergique', 'aucune', 'connue', 'dans', 'avec', 'pour', 'toute', 'tous', 'comprime', 'gelule', 'sirop', 'injectable'];

    /**
     * @param  array<int, string>  $medicaments
     * @return array<int, string>  phrases à montrer au soignant
     */
    public function conflits(?Patient $patient, array $medicaments): array
    {
        $allergies = $this->mots((string) $patient?->allergies);
        $alertes = [];

        foreach ($medicaments as $medicament) {
            $texte = $this->normaliser($medicament);
            foreach ($allergies as $allergie) {
                foreach ([$allergie, ...$this->famille($allergie)] as $terme) {
                    if (str_contains($texte, $terme)) {
                        $alertes[] = "{$medicament} (allergie notée : {$allergie})";

                        continue 3;
                    }
                }
            }
        }

        return $alertes;
    }

    private function famille(string $allergie): array
    {
        foreach (self::FAMILLES as $nom => $termes) {
            // « pénicillines » et « sulfamides » s'écrivent souvent au pluriel.
            if (str_starts_with($allergie, $nom)) {
                return $termes;
            }
        }

        return [];
    }

    private function mots(string $texte): array
    {
        $mots = preg_split('/[^a-z0-9]+/', $this->normaliser($texte), -1, PREG_SPLIT_NO_EMPTY);

        return array_values(array_unique(array_filter($mots, fn ($m) => strlen($m) >= 4 && ! in_array($m, self::MOTS_VIDES, true))));
    }

    private function normaliser(string $texte): string
    {
        return Str::lower(Str::ascii($texte));
    }

    /** Bloque tant que le soignant n'a pas confirmé ; garde ensuite la trace de l'alerte. */
    public function verifier(?Patient $patient, array $medicaments, bool $confirmee): ?string
    {
        $conflits = $this->conflits($patient, $medicaments);
        if ($conflits && ! $confirmee) {
            throw ValidationException::withMessages(['allergie' => 'Allergie possible : ' . implode(', ', $conflits) . '.']);
        }

        return $conflits ? mb_substr(implode(', ', $conflits), 0, 500) : null;
    }
}
