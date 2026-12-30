<?php

namespace Tests\Feature;

use App\Modules\Registre;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** Chaque module actif publie ses routes derrière son module de licence FAVORIX. */
class LicenceModulesRoutesTest extends TestCase
{
    public function test_every_module_is_in_the_licence_catalogue(): void
    {
        $catalogue = (array) config('favorix_license.modules');
        foreach (Registre::tous() as $module) {
            $this->assertArrayHasKey($module::codeLicence(), $catalogue, $module::nom());
        }
        foreach (Registre::tous() as $module) {
            if ($module::obligatoire()) {
                $this->assertContains($module::codeLicence(), (array) config('favorix_license.core_modules'), "{$module::nom()} est obligatoire : il doit faire partie du socle");
            }
        }
    }

    public function test_module_routes_carry_their_licence_middleware(): void
    {
        $gated = collect(Route::getRoutes()->getRoutes())
            ->flatMap(fn ($route) => collect($route->gatherMiddleware())->filter(fn ($m) => is_string($m) && str_starts_with($m, 'license.module:')))
            ->unique();

        foreach (Registre::actifs() as $module) {
            if (is_file($module::chemin('routes.php'))) {
                $this->assertContains('license.module:'.$module::codeLicence(), $gated, $module::nom());
            }
        }
    }
}
