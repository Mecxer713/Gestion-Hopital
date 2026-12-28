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
use Illuminate\Support\Number;

class SauvegarderBase extends Command
{
    protected $signature = 'sauvegarde:base';

    protected $description = 'Sauvegarde chiffrée de la base PostgreSQL, copiée hors du serveur si un disque est configuré';

    public function handle(SauvegardeService $sauvegarde): int
    {
        try {
            $r = $sauvegarde->creer();
        } catch (\Throwable $e) {
            report($e); // journal et alerte par e-mail
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info("Sauvegarde créée : {$r['fichier']} (" . Number::fileSize($r['taille']) . ').');
        $r['distant']
            ? $this->info('Copie hors du serveur vérifiée.')
            : $this->warn('Aucune copie hors du serveur : configurez SAUVEGARDE_DISQUE.');

        return self::SUCCESS;
    }
}
