<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Urgences\Tests;

use Inertia\Testing\AssertableInertia as Assert;
use Modules\Patients\Models\Patient;
use Modules\Urgences\Models\Passage;
use Tests\Feature\HospitalTestCase;

class UrgencesTest extends HospitalTestCase
{
    public function test_tri_file_et_sortie(): void
    {
        $patients = Patient::factory()->count(3)->create(['proprietaite_id' => $this->hopitalA->id]);
        $accueil = $this->utilisateur('Réceptionniste', $this->hopitalA);
        $infirmier = $this->utilisateur('Infirmier', $this->hopitalA);

        $this->actingAs($accueil);
        foreach ($patients as $p) {
            $this->post('/urgences', ['file' => 'Urgences', 'patient_id' => $p->id, 'motif' => 'Fièvre'])->assertSessionHasNoErrors();
        }
        $this->post('/urgences', ['file' => 'Urgences', 'patient_id' => $patients[0]->id, 'motif' => 'Fièvre'])->assertSessionHasErrors('patient_id');
        $this->post('/urgences', ['file' => 'Consultation', 'identite_provisoire' => 'Homme, 40 ans', 'motif' => 'Inconscient'])->assertSessionHasNoErrors();
        $this->assertSame(['U001', 'U002', 'U003', 'C001'], Passage::orderBy('id')->pluck('numero')->all());
        [$a, $b, $c, $inconnu] = Passage::orderBy('id')->get()->all();

        // L'accueil ne trie pas et ne voit pas les constantes.
        $this->put("/urgences/{$a->id}/tri", ['niveau' => 1])->assertForbidden();
        $this->put("/urgences/{$inconnu->id}/patient", ['patient_id' => $patients[0]->id])->assertSessionHasNoErrors();

        $this->actingAs($infirmier);
        $this->put("/urgences/{$a->id}/tri", ['niveau' => 4, 'constantes' => ['pouls' => 900]])->assertSessionHasErrors('constantes.pouls');
        $this->put("/urgences/{$a->id}/tri", ['niveau' => 4, 'constantes' => ['pouls' => 90, 'poids' => null]])->assertSessionHasNoErrors();
        $this->put("/urgences/{$c->id}/tri", ['niveau' => 1])->assertSessionHasNoErrors();
        // Vital, puis non trié, puis peu urgent.
        $this->get('/urgences')->assertInertia(fn (Assert $p) => $p->where('attente.0.id', $c->id)->where('attente.1.id', $b->id)->where('attente.2.id', $a->id));
        $this->get("/urgences/{$a->id}")->assertInertia(fn (Assert $p) => $p->where('passage.constantes', ['pouls' => 90]));

        $this->post("/urgences/{$c->id}/appel", ['salle' => 'Salle 2'])->assertSessionHasNoErrors();
        $this->get('/urgences/ecran')->assertInertia(fn (Assert $p) => $p->where('appels.0.numero', 'U003')->missing('appels.0.patient')->missing('appels.0.patient_id'));
        $this->post("/urgences/{$c->id}/prise-en-charge")->assertRedirect("/urgences/{$c->id}");
        $this->post("/urgences/{$c->id}/sortie", ['orientation' => 'Domicile'])->assertForbidden();
        $this->actingAs($this->utilisateur('Médecin', $this->hopitalA));
        $this->post("/urgences/{$c->id}/sortie", ['orientation' => 'Hospitalisation'])->assertSessionHasErrors('compte_rendu');
        $this->post("/urgences/{$c->id}/sortie", ['orientation' => 'Hospitalisation', 'compte_rendu' => 'Choc traité.'])->assertSessionHasNoErrors();
        $this->put("/urgences/{$c->id}/tri", ['niveau' => 5])->assertSessionHasErrors('passage');
        $this->post("/urgences/{$b->id}/sortie", ['orientation' => 'Parti sans soins'])->assertSessionHasNoErrors();
        $this->assertNull($b->fresh()->pris_en_charge_le);
        $this->get("/patients/{$patients[2]->id}")->assertOk()->assertSee('Hospitalisation');

        $this->actingAs($accueil)->get("/urgences/{$c->id}")->assertOk()->assertDontSee('Choc');
        $this->actingAs($this->utilisateur('Médecin', $this->hopitalB))->get("/urgences/{$c->id}")->assertNotFound();
    }
}
