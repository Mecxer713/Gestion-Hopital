<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Tests\Feature;

use App\Support\AlerteErreur;
use Illuminate\Support\Facades\Mail;
use Modules\Patients\Models\Patient;
use RuntimeException;

class AlerteErreurTest extends HospitalTestCase
{
    public function test_alerte_d_erreur_sans_donnees_de_patient(): void
    {
        config(['alertes.email' => 'technique@test.cd', 'mail.default' => 'array']);
        $e = new RuntimeException('Patient Ilunga Rose introuvable');
        AlerteErreur::envoyer($e);
        AlerteErreur::envoyer($e);

        $messages = Mail::mailer('array')->getSymfonyTransport()->messages();
        $this->assertCount(1, $messages);
        $texte = $messages[0]->getOriginalMessage()->getTextBody();
        $this->assertStringContainsString('RuntimeException', $texte);
        $this->assertStringNotContainsString('Ilunga', $texte);
    }
}
