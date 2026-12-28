<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Confidentialite\Tests;

use Inertia\Testing\AssertableInertia as Assert;
use LogicException;
use Modules\Confidentialite\Models\AccesDossier;
use Modules\Patients\Models\Patient;
use Tests\Feature\HospitalTestCase;

class ConfidentialiteTest extends HospitalTestCase
{
    private function patient(array $plus = []): Patient
    {
        return Patient::create(['nom_pat' => 'Mbuyi Anne', 'age_pat' => 30, 'adresse_pat' => 'x', 'tel_pat' => '0991', 'type_pat' => 'Privé', 'proprietaite_id' => $this->hopitalA->id, ...$plus]);
    }

    public function test_chaque_ouverture_du_dossier_est_notee_une_fois(): void
    {
        $patient = $this->patient();
        $this->actingAs($medecin = $this->utilisateur('Médecin', $this->hopitalA));
        $this->get("/patients/{$patient->id}")->assertOk();
        $this->get("/patients/{$patient->id}")->assertOk();
        $this->get('/patients')->assertOk();
        $this->get("/consultations/create")->assertOk();

        $this->assertSame([[$patient->id, $medecin->id, 'Consultation', 'Dossier']], AccesDossier::all()->map(fn ($a) => [$a->patient_id, $a->user_id, $a->action, $a->objet])->all());
        $this->get('/confidentialite')->assertForbidden();

        $this->actingAs($this->utilisateur('Admin', $this->hopitalA))->get('/confidentialite?search=mbuyi')->assertOk()->assertInertia(fn (Assert $p) => $p->where('acces.data.0.acteur', $medecin->name));
        $this->actingAs($this->utilisateur('Admin', $this->hopitalB))->get("/patients/{$patient->id}/confidentialite")->assertNotFound();
        $this->assertSame(1, AccesDossier::withoutGlobalScopes()->count());

        $this->expectException(LogicException::class);
        AccesDossier::withoutGlobalScopes()->first()->update(['acteur' => 'Autre']);
    }

    public function test_le_dernier_choix_du_patient_compte(): void
    {
        $patient = $this->patient();
        $this->assertNull($patient->consent('SMS'));
        $this->actingAs($this->utilisateur('Réceptionniste', $this->hopitalA));
        foreach ([true, false] as $accorde) {
            $this->post("/patients/{$patient->id}/consentements", ['objet' => 'SMS', 'accorde' => $accorde, 'mode' => 'Oral'])->assertSessionHasNoErrors();
        }
        $this->assertFalse($patient->consent('SMS'));
        $this->get("/patients/{$patient->id}/copie")->assertForbidden();
    }

    public function test_copie_du_dossier(): void
    {
        $patient = $this->patient(['allergies' => 'Pénicilline', 'ins' => 'cd-12 34']);
        $this->actingAs($this->utilisateur('Médecin', $this->hopitalA));
        $this->get("/patients/{$patient->id}/copie")->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->get("/patients/{$patient->id}/copie?format=json")->assertOk()->assertJsonPath('patient.allergies', 'Pénicilline')->assertJsonPath('patient.ins', 'CD1234')->assertJsonMissingPath('rubriques.factures');
    }
}
