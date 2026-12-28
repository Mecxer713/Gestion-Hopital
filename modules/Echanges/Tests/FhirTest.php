<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Echanges\Tests;

use Modules\Confidentialite\Models\AccesDossier;
use Modules\Confidentialite\Models\Consentement;
use Modules\Echanges\Models\ClientApi;
use Modules\Laboratoire\Models\ExamenLabo;
use Modules\Patients\Models\Patient;
use Modules\Soins\Models\Consultation;
use Modules\Soins\Services\OrdonnanceService;
use Tests\Feature\HospitalTestCase;

class FhirTest extends HospitalTestCase
{
    /** Crée un accès par la page d'administration et rend son jeton. */
    private function jeton(array $ressources): string
    {
        $this->actingAs($this->utilisateur('Admin', $this->hopitalA))
            ->post('/echanges', ['nom' => 'Registre', 'ressources' => $ressources, 'expire_le' => now()->addMonth()->toDateString()])->assertSessionHasNoErrors();
        $jeton = session('identifiants')['jeton'];
        $this->get('/echanges')->assertOk()->assertDontSee(hash('sha256', $jeton));
        auth()->logout();

        return $jeton;
    }

    private function patient(array $plus = []): Patient
    {
        return Patient::create(['nom_pat' => 'Ilunga Marie', 'date_naissance' => '1990-05-02', 'sexe' => 'F', 'adresse_pat' => 'x', 'tel_pat' => '0991', 'type_pat' => 'Privé', 'proprietaite_id' => $this->hopitalA->id, ...$plus]);
    }

    public function test_lecture_limitee_a_l_hopital_et_aux_droits_du_jeton(): void
    {
        $patient = $this->patient(['ins' => 'CD1', 'allergies' => 'Pénicilline']);
        $autre = $this->patient(['proprietaite_id' => $this->hopitalB->id]);
        $this->getJson('/api/fhir/Patient')->assertUnauthorized()->assertJsonPath('resourceType', 'OperationOutcome');
        $this->getJson('/api/fhir/metadata')->assertOk()->assertJsonPath('fhirVersion', '4.0.1');

        $jeton = $this->jeton(['Patient']);
        $this->withToken($jeton);
        $this->getJson('/api/fhir/Patient')->assertOk()->assertHeader('content-type', 'application/fhir+json; charset=utf-8')
            ->assertJsonPath('total', 1)->assertJsonPath('entry.0.resource.id', "dossier-{$patient->id}")
            ->assertJsonPath('entry.0.resource.birthDate', '1990-05-02')->assertJsonPath('entry.0.resource.gender', 'female')
            ->assertDontSee('Pénicilline');
        $this->getJson("/api/fhir/Patient/dossier-{$autre->id}")->assertNotFound();
        $this->getJson('/api/fhir/Patient?identifier=CD1')->assertJsonPath('total', 1);
        $this->getJson('/api/fhir/Patient?nom=x')->assertStatus(400);
        $this->getJson('/api/fhir/Observation')->assertForbidden();
        $this->assertSame('Logiciel : Registre', AccesDossier::withoutGlobalScopes()->first()->acteur);

        Consentement::create(['proprietaite_id' => $this->hopitalA->id, 'patient_id' => $patient->id, 'objet' => 'Partage', 'accorde' => false, 'mode' => 'Oral']);
        $this->getJson('/api/fhir/Patient')->assertJsonPath('total', 0);
        $this->getJson("/api/fhir/Patient/dossier-{$patient->id}")->assertNotFound();

        ClientApi::withoutGlobalScopes()->first()->update(['revoque_le' => now()]);
        $this->getJson('/api/fhir/Patient')->assertUnauthorized();
    }

    public function test_ressources_cliniques_et_pages_suivantes(): void
    {
        $patient = $this->patient();
        $examen = ExamenLabo::forceCreate(['proprietaite_id' => $this->hopitalA->id, 'patient_id' => $patient->id, 'type_examen' => 'NFS', 'statut' => 'Terminé', 'valide_le' => now(), 'num_examen' => 'EX-1']);
        $examen->resultats()->createMany([
            ['parametre' => 'Hémoglobine', 'valeur' => '8,5', 'unite' => 'g/dL', 'valeur_min' => 12, 'valeur_max' => 16, 'anormal' => true],
            ['parametre' => 'Malaria', 'valeur' => 'Positif', 'anormal' => true],
        ]);
        app(OrdonnanceService::class)->creer(['patient_id' => $patient->id, 'datedes' => now()->toDateString(), 'nom_medecin' => 'Dr A'], [['medicament' => 'Quinine', 'quantite' => 10, 'dose' => '1 cp']], false, $this->hopitalA->id);
        Consultation::factory()->count(3)->create(['proprietaite_id' => $this->hopitalA->id, 'numP' => $patient->id]);

        $this->withToken($this->jeton(['Observation', 'DiagnosticReport', 'MedicationRequest', 'Encounter']));
        $this->getJson("/api/fhir/Observation?patient=Patient/dossier-{$patient->id}")->assertOk()->assertJsonPath('total', 2)
            ->assertJsonPath('entry.0.resource.valueQuantity.value', 8.5)->assertJsonPath('entry.1.resource.valueString', 'Positif')
            ->assertJsonPath('entry.0.resource.subject.reference', "Patient/dossier-{$patient->id}");
        $this->getJson('/api/fhir/DiagnosticReport')->assertJsonPath('entry.0.resource.status', 'final')->assertJsonCount(2, 'entry.0.resource.result');
        $this->getJson('/api/fhir/MedicationRequest')->assertJsonPath('entry.0.resource.medicationCodeableConcept.text', 'Quinine');

        $page = $this->getJson('/api/fhir/Encounter?_count=2')->assertJsonPath('total', 3)->assertJsonCount(2, 'entry');
        $this->getJson($page->json('link.1.url'))->assertJsonCount(1, 'entry')->assertJsonCount(1, 'link');
        $this->getJson('/api/fhir/Encounter?_lastUpdated=ge2999-01-01')->assertJsonPath('total', 0);
    }
}
