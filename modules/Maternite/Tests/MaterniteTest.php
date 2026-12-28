<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Maternite\Tests;

use Modules\Maternite\Models\Grossesse;
use Modules\Maternite\Services\MaterniteService;
use Modules\Patients\Models\Patient;
use Tests\Feature\HospitalTestCase;

class MaterniteTest extends HospitalTestCase
{
    public function test_de_la_grossesse_aux_dossiers_des_jumeaux(): void
    {
        $mere = Patient::factory()->create(['proprietaite_id' => $this->hopitalA->id, 'sexe' => 'F', 'nom_pat' => 'Kabedi']);
        $homme = Patient::factory()->create(['proprietaite_id' => $this->hopitalA->id, 'sexe' => 'M']);
        $this->actingAs($this->utilisateur('Infirmier', $this->hopitalA));

        $this->post('/maternite', ['patient_id' => $homme->id, 'terme_prevu' => now()->addMonth()->toDateString()])->assertSessionHasErrors('patient_id');
        $this->post('/maternite', ['patient_id' => $mere->id])->assertSessionHasErrors('dernieres_regles');
        $regles = today()->subDays(7 * 37 + 2);
        $ouvrir = fn () => $this->post('/maternite', ['patient_id' => $mere->id, 'dernieres_regles' => $regles->toDateString(), 'gestite' => 2, 'parite' => 1]);
        $ouvrir()->assertSessionHasNoErrors();
        $ouvrir()->assertSessionHasErrors('patient_id');

        $grossesse = Grossesse::sole();
        $this->assertSame($regles->copy()->addDays(280)->toDateString(), $grossesse->terme_prevu->toDateString());
        $this->assertSame('37 semaines + 2 j', $grossesse->age());
        $this->get("/patients/{$mere->id}")->assertSee('Grossesse en cours');

        $visite = ['type' => 'Prénatale', 'date' => today()->toDateString(), 'ta_systolique' => 120, 'ta_diastolique' => 80];
        $this->post("/maternite/{$grossesse->id}/visites", $visite)->assertSessionHasNoErrors();
        $this->post("/maternite/{$grossesse->id}/visites", ['type' => 'Postnatale'] + $visite)->assertSessionHasErrors('type');

        $jumeaux = [['sexe' => 'F', 'etat' => 'Vivant', 'poids' => 2400, 'apgar_1' => 8, 'apgar_5' => 9], ['sexe' => 'M', 'etat' => 'Mort-né', 'poids' => 1900]];
        $naissance = ['date' => now()->subMinute()->format('Y-m-d\TH:i'), 'mode' => 'Césarienne', 'etat_mere' => 'Bon', 'praticien' => 'Dr A', 'enfants' => $jumeaux];
        $this->post("/maternite/{$grossesse->id}/accouchement", $naissance)->assertSessionHasNoErrors();
        $this->post("/maternite/{$grossesse->id}/accouchement", $naissance)->assertSessionHasErrors('date');

        $enfants = $grossesse->fresh()->accouchement->enfants;
        $this->assertSame('Enfant de Kabedi (1)', $enfants[0]->patient->nom_pat);
        $this->assertNull($enfants[1]->patient_id);
        $this->get("/maternite/{$grossesse->id}")->assertOk();
        $this->get('/maternite?statut=' . urlencode('Accouchée'))->assertOk()->assertSee('Kabedi');

        $chiffres = app(MaterniteService::class)->indicateurs(now()->subHours(20)->startOfDay(), now()->endOfMonth())['Maternité'];
        $this->assertSame([1, 1, 1, 1, 1, 1], [$chiffres['Visites prénatales'], $chiffres['Accouchements'], $chiffres['Césariennes'], $chiffres['Naissances vivantes'], $chiffres['Mort-nés'], $chiffres['Nés vivants de moins de 2 500 g']]);

        $this->actingAs($this->utilisateur('Réceptionniste', $this->hopitalA))->get('/maternite')->assertForbidden();
    }
}
