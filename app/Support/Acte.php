<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */


namespace App\Support;

use App\Modules\Extensions;
use Illuminate\Database\Eloquent\Model;

/**
 * Un acte fait dans un service arrive de lui-même sur le compte du patient. Le module qui le fait
 * ne connaît pas la facturation : il le signale ici, et elle écoute « acte.realise ».
 */
class Acte
{
    /**
     * @param  array<int, string>  $cles  du plus précis au plus général, pour trouver le tarif : ['labo:modele:4', 'labo:Hématologie', 'labo']
     */
    public static function realise(Model $source, ?int $patient, array $cles, string $libelle, string $categorie, float $quantite = 1): void
    {
        if ($patient) {
            Extensions::appeler('acte.realise', $source, $patient, $cles, $libelle, $categorie, $quantite);
        }
    }

    public static function annule(Model $source): void
    {
        Extensions::appeler('acte.annule', $source);
    }
}
