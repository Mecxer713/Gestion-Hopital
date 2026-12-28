<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Tests\Feature;

use App\Modules\Registre;
use Illuminate\Support\Facades\Route;
use LogicException;
use Tests\TestCase;

class ModulesTest extends TestCase
{
    protected function tearDown(): void
    {
        unset($_ENV['MODULES_DESACTIVES'], $_SERVER['MODULES_DESACTIVES']);
        parent::tearDown();
    }

    public function test_un_module_coupe_disparait_sans_toucher_aux_autres(): void
    {
        $_ENV['MODULES_DESACTIVES'] = $_SERVER['MODULES_DESACTIVES'] = 'Agenda, Pharmacie';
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
