<?php

namespace App\Licensing\Console;

use App\Licensing\LicenseClient;
use Illuminate\Console\Command;

class LicenseActivate extends Command
{
    protected $signature = 'license:activate';

    protected $description = 'Active cette installation auprès du serveur de licences FAVORIX';

    public function handle(LicenseClient $license): int
    {
        if (! $license->configured()) {
            $this->error('Renseignez LICENSE_SERVER_URL, LICENSE_SERVER_API_KEY et LICENSE_KEY dans le .env.');

            return self::FAILURE;
        }
        $result = $license->activate();
        if (! $result['valid']) {
            $this->error('Activation refusée : '.$result['status'].' — '.$result['message']);

            return self::FAILURE;
        }
        $this->info('Installation activée. Modules de la licence : '.(implode(', ', $result['features']) ?: 'socle uniquement').'.');

        return self::SUCCESS;
    }
}
