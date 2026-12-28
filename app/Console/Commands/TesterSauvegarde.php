<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace App\Console\Commands;

use App\Services\SauvegardeService;
use Illuminate\Console\Command;

class TesterSauvegarde extends Command
{
    protected $signature = 'sauvegarde:tester';

    protected $description = 'Restaure la dernière sauvegarde dans une base séparée pour vérifier qu\'elle est utilisable';

    public function handle(SauvegardeService $sauvegarde): int
    {
        try {
            $r = $sauvegarde->tester();
        } catch (\Throwable $e) {
            report($e); // journal et alerte par e-mail
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info("Sauvegarde restaurée avec succès : {$r['fichier']}");
        $this->table(['Table', 'Lignes'], collect($r['lignes'])->map(fn ($n, $t) => [$t, $n])->values()->all());

        return self::SUCCESS;
    }
}
