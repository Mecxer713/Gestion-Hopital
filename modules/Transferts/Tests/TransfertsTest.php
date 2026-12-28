<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Transferts\Tests;

use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\Confidentialite\Models\Consentement;
use Modules\Patients\Models\Patient;
use Modules\Soins\Models\Consultation;
use Modules\Transferts\Models\Transfert;
use Tests\Feature\HospitalTestCase;

class TransfertsTest extends HospitalTestCase
{
    public function test_envoi_avec_accord_et_reception(): void
    {
        $patient = Patient::factory()->create(['proprietaite_id' => $this->hopitalA->id, 'nom_pat' => 'Mbuyi Jean', 'allergies' => 'Pénicilline', 'ins' => 'CD77']);
        Consultation::factory()->create(['proprietaite_id' => $this->hopitalA->id, 'numP' => $patient->id, 'observation' => 'Fracture du fémur']);
        $medecinA = $this->utilisateur('Médecin', $this->hopitalA);
        $medecinB = $this->utilisateur('Médecin', $this->hopitalB);
        $data = ['destination_id' => $this->hopitalB->id, 'motif' => 'Chirurgie', 'base_accord' => 'Accord du patient', 'rubriques' => ['consultations']];
        $accord = fn (bool $oui) => Consentement::create(['proprietaite_id' => $this->hopitalA->id, 'patient_id' => $patient->id, 'objet' => 'Partage', 'accorde' => $oui, 'mode' => 'Oral']);

        $this->actingAs($medecinA)->get("/transferts/patients/{$patient->id}")->assertOk();
        $envoyer = fn (array $plus = []) => $this->post("/transferts/patients/{$patient->id}", $plus + $data);
        $envoyer()->assertSessionHasErrors('base_accord');
        $accord(false);
        $envoyer(['base_accord' => 'Urgence vitale'])->assertSessionHasErrors('patient_id');
        $accord(true);
        $envoyer(['rubriques' => ['factures']])->assertSessionHasErrors('rubriques.0'); // un médecin ne voit pas les factures
        $envoyer()->assertSessionHasNoErrors();

        $transfert = Transfert::sole();
        $this->assertStringNotContainsString('Mbuyi', DB::table('transferts')->value('dossier')); // chiffré en base
        $this->get("/transferts/{$transfert->id}")->assertOk();
        $this->post("/transferts/{$transfert->id}/accepter")->assertForbidden();

        $this->actingAs($medecinB)->get('/transferts')->assertInertia(fn (Assert $p) => $p->where('transferts.data.0.patient', 'Mbuyi Jean'));
        $this->get("/transferts/{$transfert->id}")->assertOk()->assertSee('Fracture du f')->assertSee('nicilline')->assertDontSee('"url":"http://localhost/consultations', false);
        $this->get("/patients/{$patient->id}")->assertNotFound(); // l'original reste chez l'envoyeur
        $this->post("/transferts/{$transfert->id}/accepter", ['patient_id' => $patient->id])->assertSessionHasErrors('patient_id');
        $this->post("/transferts/{$transfert->id}/accepter")->assertSessionHasNoErrors();
        $nouveau = Patient::sole();
        $this->assertSame(['Mbuyi Jean', 'CD77', $this->hopitalB->id], [$nouveau->nom_pat, $nouveau->ins, $nouveau->proprietaite_id]);
        $this->get("/patients/{$nouveau->id}")->assertOk()->assertSee("transferts\/{$transfert->id}", false);
        $this->post("/transferts/{$transfert->id}/refuser", ['reponse' => 'x'])->assertSessionHasErrors('transfert');

        // Un troisième hôpital ne voit rien.
        $tiers = $this->hopitalA->replicate();
        $tiers->nom_firme = 'Hôpital C';
        $tiers->save();
        $this->actingAs($this->utilisateur('Médecin', $tiers))->get("/transferts/{$transfert->id}")->assertNotFound();
    }

    public function test_un_envoi_annule_disparait(): void
    {
        $patient = Patient::factory()->create(['proprietaite_id' => $this->hopitalA->id]);
        $this->actingAs($this->utilisateur('Médecin', $this->hopitalA))
            ->post("/transferts/patients/{$patient->id}", ['destination_id' => $this->hopitalB->id, 'motif' => 'x', 'base_accord' => 'Urgence vitale', 'rubriques' => []])->assertSessionHasNoErrors();
        $transfert = Transfert::sole();
        $this->assertSame('Urgence vitale', $transfert->base_accord);
        $this->post("/transferts/{$transfert->id}/annuler")->assertSessionHas('success');
        $this->actingAs($this->utilisateur('Médecin', $this->hopitalB))->get("/transferts/{$transfert->id}")->assertNotFound();
    }
}
