<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace App\Support\Fhir;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Traduit un modèle en ressource FHIR R4. Chaque module fournit les siennes par le point
 * d'extension « fhir », avec la clé « Type:source » (par exemple « Encounter:sejour »).
 */
abstract class Ressource
{
    /** Colonne qui désigne le patient. */
    public string $clePatient = 'patient_id';

    abstract public function requete(): Builder;

    /** @return array<string, mixed> sans resourceType ni id */
    abstract public function convertir(Model $modele): array;

    protected function patient(int|string|null $id): ?array
    {
        return $id ? ['reference' => "Patient/dossier-{$id}"] : null;
    }

    protected function code(string $systeme, string $code, ?string $libelle = null): array
    {
        return array_filter(['system' => $systeme, 'code' => $code, 'display' => $libelle]);
    }

    /** FHIR refuse les valeurs vides. */
    public static function nettoyer(array $donnees): array
    {
        return array_filter(
            array_map(fn ($v) => is_array($v) ? self::nettoyer($v) : $v, $donnees),
            fn ($v) => $v !== null && $v !== '' && $v !== [],
        );
    }
}
