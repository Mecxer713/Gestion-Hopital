<?php

namespace App\Licensing\Console;

use App\Licensing\LicenseClient;
use Illuminate\Console\Command;

class LicenseStatus extends Command
{
    protected $signature = 'license:status {--fresh : Ignore le cache et interroge le serveur}';

    protected $description = 'Affiche l’état de la licence FAVORIX et les modules couverts';

    public function handle(LicenseClient $license): int
    {
        $result = $license->check((bool) $this->option('fresh'));
        $this->line('Produit : '.config('favorix_license.product_slug'));
        $this->line('Licence : '.($result['valid'] ? 'valide' : 'invalide').' ('.$result['status'].') — '.$result['message']);
        $this->line('Blocage des modules : '.($license->enforced() ? 'actif' : 'désactivé (LICENSE_ENFORCE=false)'));
        $licensed = $license->modules();
        $rows = [];
        foreach ((array) config('favorix_license.modules', []) as $code => $label) {
            $core = in_array($code, (array) config('favorix_license.core_modules', []), true);
            $rows[] = [$code, $label, $core ? 'socle' : (in_array($code, $licensed, true) ? 'oui' : 'non')];
        }
        $this->table(['Module', 'Libellé', 'Couvert'], $rows);

        return $result['valid'] ? self::SUCCESS : self::FAILURE;
    }
}
