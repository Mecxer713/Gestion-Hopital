<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Urgences\Services;

use App\Models\Proprietaite;
use Illuminate\Support\Facades\DB;
use Modules\Urgences\Models\Passage;

class FileAttenteService
{
    /** Donne le prochain numéro du jour, sans doublon même si deux guichets valident ensemble. */
    public function accueillir(array $data, int $hopital): Passage
    {
        return DB::transaction(function () use ($data, $hopital) {
            Proprietaite::whereKey($hopital)->lockForUpdate()->first();
            $jour = now()->toDateString();
            $rang = Passage::where(['jour' => $jour, 'file' => $data['file']])->count() + 1;

            return Passage::create([
                ...$data, 'proprietaite_id' => $hopital, 'jour' => $jour, 'arrive_le' => now(), 'statut' => Passage::ATTENTE,
                'numero' => Passage::FILES[$data['file']] . str_pad((string) $rang, 3, '0', STR_PAD_LEFT),
            ]);
        });
    }
}
