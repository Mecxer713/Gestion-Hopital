<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Facturation\Services;

use Illuminate\Validation\ValidationException;
use Modules\Facturation\Models\TauxChange;

/** Conversion au taux que l'hôpital a saisi. Aucun taux n'est jamais deviné. */
class ChangeService
{
    /** Combien vaut 1 « de » en « vers », ou null si l'hôpital n'a pas saisi ce taux. */
    public function taux(int $hopital, string $de, string $vers): ?float
    {
        if ($de === $vers) {
            return 1.0;
        }

        $dernier = TauxChange::where('proprietaite_id', $hopital)
            ->where(fn ($q) => $q->where(['de' => $de, 'vers' => $vers])->orWhere(fn ($q) => $q->where(['de' => $vers, 'vers' => $de])))
            ->latest('id')->first();

        return match (true) {
            ! $dernier => null,
            $dernier->de === $de => $dernier->taux,
            default => 1 / $dernier->taux,
        };
    }

    public function exiger(int $hopital, string $de, string $vers): float
    {
        return $this->taux($hopital, $de, $vers)
            ?? throw ValidationException::withMessages(['devise_recue' => "Aucun taux de change n'est enregistré entre {$de} et {$vers}. Un comptable peut l'ajouter dans la page Caisse."]);
    }

    /** Ce qu'il faut remettre dans une devise pour couvrir ce montant, arrondi à la plus petite unité utile. */
    public function equivalent(float $montant, float $taux, string $devise): float
    {
        $pas = $devise === 'CDF' ? 1 : 100; // pas de centimes de franc

        return ceil(round($montant * $taux * $pas, 4)) / $pas;
    }
}
