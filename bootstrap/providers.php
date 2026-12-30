<?php

use App\Providers\AppServiceProvider;

return [
    AppServiceProvider::class,
    App\Providers\FortifyServiceProvider::class,
    App\Providers\ModulesServiceProvider::class,
    KongoConnect\Sdk\Providers\LaravelServiceProvider::class,
    App\Licensing\LicensingServiceProvider::class,
];
