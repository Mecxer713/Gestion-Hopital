<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\SoinsInfirmiers\Tests;

use Inertia\Testing\AssertableInertia as Assert;
use Modules\Facturation\Models\ActeFacturable;
use Modules\Facturation\Models\Tarif;
use Modules\Patients\Models\Patient;
use Modules\SoinsInfirmiers\Models\SoinPlanifie;
use Tests\Feature\HospitalTestCase;

class SoinsInfirmiersTest extends HospitalTestCase
{
    public function test_plan_execution_et_constantes(): void
    {
        $patient = Patient::factory()->create(['proprietaite_id' => $this->hopitalA->id]);
        Tarif::create(['proprietaite_id' => $this->hopitalA->id, 'libelle' => 'Injection', 'categorie' => 'Soins', 'prix' => 3, 'devise' => 'USD', 'declencheur' => 'soin:Injection']);
        $soin = ['type' => 'Injection', 'libelle' => 'Ceftriaxone 1 g', 'debut' => now()->subHour()->format('Y-m-d\TH:i'), 'nombre' => 3];

        $this->actingAs($this->utilisateur('Médecin', $this->hopitalA))->post("/patients/{$patient->id}/soins", $soin)->assertSessionHasErrors('toutes_les');
        $this->post("/patients/{$patient->id}/soins", [...$soin, 'toutes_les' => 8])->assertSessionHasNoErrors();
        [$a, $b, $c] = SoinPlanifie::orderBy('prevu_le')->get()->all();
        $this->assertEquals(8, $a->prevu_le->diffInHours($b->prevu_le));
        $this->patch("/soins/{$a->id}", ['fait' => true])->assertForbidden(); // prescrire n'est pas exécuter

        $this->actingAs($this->utilisateur('Infirmier', $this->hopitalA));
        $this->get('/soins')->assertInertia(fn (Assert $p) => $p->has('a_faire', 2)->where('a_faire.0.retard', fn ($r) => $r >= 59));
        $this->patch("/soins/{$a->id}", ['fait' => true])->assertSessionHasNoErrors();
        $this->patch("/soins/{$a->id}", ['fait' => true])->assertSessionHasErrors('soin');
        $this->patch("/soins/{$b->id}", ['fait' => false])->assertSessionHasErrors('commentaire');
        $this->patch("/soins/{$b->id}", ['fait' => false, 'commentaire' => 'Refus du patient'])->assertSessionHasNoErrors();
        $this->assertSame(3.0, ActeFacturable::sole()->prix); // seul le soin fait se facture
        $this->delete("/soins/{$a->id}")->assertSessionHasErrors('soin');
        $this->delete("/soins/{$c->id}")->assertSessionHasNoErrors();

        $this->post("/patients/{$patient->id}/constantes", ['mesures' => ['pouls' => 900]])->assertSessionHasErrors('mesures.pouls');
        $this->post("/patients/{$patient->id}/constantes", ['mesures' => ['pouls' => null]])->assertSessionHasErrors('mesures');
        $this->post("/patients/{$patient->id}/constantes", ['mesures' => ['pouls' => 80, 'temperature' => 37.5]])->assertSessionHasNoErrors();
        $this->get("/patients/{$patient->id}/soins")->assertInertia(fn (Assert $p) => $p->where('constantes.0.mesures.pouls', 80));
        $this->get("/patients/{$patient->id}")->assertOk()->assertSee('Refus du patient');
        $this->actingAs($this->utilisateur('Réceptionniste', $this->hopitalA))->get('/soins')->assertForbidden();
    }
}
