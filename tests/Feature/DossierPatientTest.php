<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Tests\Feature;

use App\Models\Consultation;
use App\Models\Facture;
use App\Models\Patient;
use Inertia\Testing\AssertableInertia as Assert;

class DossierPatientTest extends HospitalTestCase
{
    private function donnees(array $plus = []): array
    {
        return ['nom_pat' => 'Kabila Jean', 'age_pat' => 30, 'adresse_pat' => 'Kinshasa', 'tel_pat' => '0999', 'type_pat' => 'Privé', ...$plus];
    }

    private function patient(array $plus = []): Patient
    {
        return Patient::create([...$this->donnees(), 'proprietaite_id' => $this->hopitalA->id, ...$plus]);
    }

    public function test_numero_de_dossier_continu_par_hopital(): void
    {
        foreach ([[$this->hopitalA, 'P-000001'], [$this->hopitalA, 'P-000002'], [$this->hopitalB, 'P-000001']] as [$hopital, $attendu]) {
            $this->assertSame($attendu, Patient::create([...$this->donnees(), 'proprietaite_id' => $hopital->id])->num_dossier);
        }
    }

    public function test_l_age_suit_la_date_de_naissance(): void
    {
        $this->actingAs($this->utilisateur('Réceptionniste', $this->hopitalA));
        $this->post('/patients', $this->donnees(['age_pat' => null, 'date_naissance' => now()->subYears(10)->toDateString()]))->assertSessionHasNoErrors();
        $this->assertEquals(10, Patient::first()->age_pat);
        $this->travel(2)->years();
        $this->assertEquals(12, Patient::first()->age_pat);
        $this->post('/patients', $this->donnees(['age_pat' => null]))->assertSessionHasErrors('age_pat');
    }

    public function test_les_donnees_medicales_restent_aux_soignants(): void
    {
        $patient = $this->patient(['allergies' => 'Pénicilline']);

        $this->actingAs($this->utilisateur('Réceptionniste', $this->hopitalA));
        $this->get("/patients/{$patient->id}")->assertOk()->assertDontSee('Pénicilline')
            ->assertInertia(fn (Assert $p) => $p->missing('dossier.consultations')->has('dossier.factures'));
        $this->getJson('/patients-recherche?q=kabila')->assertJsonCount(1)->assertJsonMissing(['allergies' => 'Pénicilline']);
        $this->put("/patients/{$patient->id}", $this->donnees(['allergies' => 'aucune']))->assertSessionHasNoErrors();
        $this->assertSame('Pénicilline', $patient->fresh()->allergies);

        $this->actingAs($this->utilisateur('Médecin', $this->hopitalA));
        $this->get("/patients/{$patient->id}")->assertInertia(fn (Assert $p) => $p
            ->where('patient.allergies', 'Pénicilline')->has('dossier.consultations')->missing('dossier.factures'));
    }

    public function test_fusionner_deux_dossiers(): void
    {
        $garde = $this->patient();
        $doublon = $this->patient(['nom_pat' => 'KABILA jean', 'allergies' => 'Aspirine']);
        $facture = Facture::factory()->create(['proprietaite_id' => $this->hopitalA->id, 'patient_id' => $doublon->id]);
        $autre = Patient::create([...$this->donnees(), 'proprietaite_id' => $this->hopitalB->id]);

        $this->actingAs($this->utilisateur('Médecin', $this->hopitalA))
            ->post("/patients/{$garde->id}/fusionner", ['doublon_id' => $doublon->id])->assertForbidden();

        $this->actingAs($this->utilisateur('Admin', $this->hopitalA));
        $this->get('/patients-qualite')->assertInertia(fn (Assert $p) => $p->has('doublons', 1));
        $this->post("/patients/{$garde->id}/fusionner", ['doublon_id' => $autre->id])->assertSessionHasErrors('doublon_id');
        $this->post("/patients/{$garde->id}/fusionner", ['doublon_id' => $doublon->id])->assertSessionHas('success');

        $this->assertSame($garde->id, $facture->fresh()->patient_id);
        $this->assertSoftDeleted($doublon);
        $this->assertStringContainsString('Aspirine', $garde->fresh()->allergies);
    }

    public function test_relier_un_ancien_document(): void
    {
        $patient = $this->patient();
        $facture = Facture::factory()->create(['proprietaite_id' => $this->hopitalA->id, 'nom_patient' => 'J. Kabila']);
        $this->actingAs($this->utilisateur('Admin', $this->hopitalA));
        $this->post('/patients-qualite/relier', ['type' => 'facture', 'id' => $facture->id, 'patient_id' => $patient->id])->assertSessionHas('success');
        $this->assertSame($patient->id, $facture->fresh()->patient_id);
    }
}
