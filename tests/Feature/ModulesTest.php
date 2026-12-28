<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Tests\Feature;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use App\Modules\Registre;
use Illuminate\Support\Facades\Route;
use LogicException;
use Tests\TestCase;

class ModulesTest extends TestCase
{
    private array $desactives = [];

    /** Réglé juste après la lecture de la configuration, quel que soit le fichier .env du poste. */
    public function createApplication()
    {
        $app = require Application::inferBasePath() . '/bootstrap/app.php';
        $app->afterBootstrapping(LoadConfiguration::class, fn ($app) => $app['config']->set('modules.desactives', $this->desactives));
        $app->make(Kernel::class)->bootstrap();

        return $app;
    }

    public function test_un_module_coupe_disparait_sans_toucher_aux_autres(): void
    {
        $this->desactives = ['Agenda', 'RH', 'Pharmacie'];
        $this->refreshApplication();

        $this->assertFalse(Route::has('rendezvous.index'));
        $this->assertFalse(Route::has('delivrances.index'));
        $this->assertTrue(Route::has('ordonnances.index'));
    }

    public function test_une_configuration_incoherente_est_refusee(): void
    {
        foreach (['Patients' => 'obligatoire', 'Soins' => 'a besoin de', 'Inconnu' => 'n\'existe pas'] as $nom => $message) {
            config(['modules.desactives' => [$nom]]);
            try {
                Registre::verifier();
                $this->fail("{$nom} aurait dû être refusé.");
            } catch (LogicException $e) {
                $this->assertStringContainsString($message, $e->getMessage());
            }
        }
    }
}
