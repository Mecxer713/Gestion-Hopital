<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Confidentialite\Tests;

use App\Models\Service;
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

    public function test_hors_de_son_service_un_soignant_passe_par_l_acces_d_urgence(): void
    {
        $patient = Patient::factory()->create(['proprietaite_id' => $this->hopitalA->id]);
        $directeur = $this->utilisateur('Directeur médical', $this->hopitalA);
        $medecin = $this->utilisateur('Médecin', $this->hopitalA);
        $prescrire = fn () => $this->actingAs($medecin)->post('/imagerie', ['patient_id' => $patient->id, 'modalite' => 'Radiographie', 'region' => 'Thorax', 'indication' => 'Toux', 'prescripteur' => 'Dr A', 'urgent' => false]);
        $prescrire()->assertSessionHasNoErrors();

        // Affecté à un service, il ne modifie plus que les patients de ce service.
        $medecin->services()->attach(Service::create(['proprietaite_id' => $this->hopitalA->id, 'nom' => 'Chirurgie']));
        $prescrire()->assertRedirect("/patients/{$patient->id}/acces-urgence");
        $this->assertDatabaseCount('demandes_imagerie', 1);
        $this->get("/patients/{$patient->id}")->assertOk();

        $this->post("/patients/{$patient->id}/acces-urgence", ['motif' => 'court'])->assertSessionHasErrors('motif');
        $this->post("/patients/{$patient->id}/acces-urgence", ['motif' => 'Détresse respiratoire, seul médecin présent'])->assertSessionHasNoErrors();
        $prescrire()->assertSessionHasNoErrors();
        $this->assertDatabaseCount('demandes_imagerie', 2);
        $this->assertSame('Accès d\'urgence à un dossier', $directeur->unreadNotifications()->sole()->data['titre']);
        $this->actingAs($directeur)->get('/acces-urgence')->assertInertia(fn (Assert $p) => $p->where('acces.data.0.user.name', $medecin->name));

        $this->travel(5)->hours();
        $prescrire()->assertRedirect("/patients/{$patient->id}/acces-urgence");
    }
}
