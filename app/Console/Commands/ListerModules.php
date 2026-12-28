<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace App\Console\Commands;

use App\Modules\Registre;
use Illuminate\Console\Command;

class ListerModules extends Command
{
    protected $signature = 'modules';

    protected $description = 'Liste les modules, leur état et leurs dépendances';

    public function handle(): int
    {
        $this->table(['Module', 'État', 'Dépend de', 'Rôle'], array_map(fn (string $m) => [
            $m::nom(),
            $m::obligatoire() ? 'obligatoire' : (Registre::actif($m) ? 'actif' : 'désactivé'),
            implode(', ', array_map(fn (string $d) => $d::nom(), $m::dependances())) ?: 'rien',
            $m::description(),
        ], Registre::tous()));

        return self::SUCCESS;
    }
}
