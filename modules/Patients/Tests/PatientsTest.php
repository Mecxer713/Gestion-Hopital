<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Patients\Tests;

use Inertia\Testing\AssertableInertia as Assert;
use Maatwebsite\Excel\Excel as Format;
use Maatwebsite\Excel\Facades\Excel;
use Modules\Facturation\Models\Facture;
use Modules\Patients\Exports\PatientsExport;
use Modules\Patients\Models\Patient;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\Feature\HospitalTestCase;

class PatientsTest extends HospitalTestCase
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
            ->assertInertia(fn (Assert $p) => $p->where('dossier', fn ($d) => collect($d)->pluck('cle')->contains('factures') && ! collect($d)->pluck('cle')->contains('consultations')));
        $this->getJson('/patients-recherche?q=kabila')->assertJsonCount(1)->assertJsonMissing(['allergies' => 'Pénicilline']);
        $this->put("/patients/{$patient->id}", $this->donnees(['allergies' => 'aucune']))->assertSessionHasNoErrors();
        $this->assertSame('Pénicilline', $patient->fresh()->allergies);

        $this->actingAs($this->utilisateur('Médecin', $this->hopitalA));
        $this->get("/patients/{$patient->id}")->assertInertia(fn (Assert $p) => $p
            ->where('patient.allergies', 'Pénicilline')->where('dossier', fn ($d) => collect($d)->pluck('cle')->contains('consultations') && ! collect($d)->pluck('cle')->contains('factures')));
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

    public function test_creer_un_patient_et_l_exporter(): void
    {
        $this->actingAs($this->utilisateur('Admin', $this->hopitalA));
        // Le formulaire envoie l'âge sous forme de nombre JSON.
        $this->postJson('/patients', [
            'nom_pat' => '=1+1', 'age_pat' => 34, 'adresse_pat' => 'Gombe', 'tel_pat' => '+243810000001', 'type_pat' => 'Privé',
        ])->assertRedirect('/patients/' . Patient::value('id'));

        $fichier = tempnam(sys_get_temp_dir(), 'xlsx');
        file_put_contents($fichier, Excel::raw(new PatientsExport, Format::XLSX));
        $feuille = IOFactory::load($fichier)->getActiveSheet();
        unlink($fichier);

        $this->assertSame('s', $feuille->getCell('B2')->getDataType()); // pas une formule
        $this->assertSame('+243810000001', $feuille->getCell('E2')->getValue());
        $this->get('/patients-export')->assertOk();
        $this->get('/factures-export')->assertOk();
    }

    public function test_identifiant_national_unique_et_repris_par_la_fusion(): void
    {
        $this->actingAs($this->utilisateur('Admin', $this->hopitalA));
        $garde = $this->patient();
        $doublon = $this->patient(['ins' => 'cd 001-22', 'ins_verifie_le' => now()->toDateString()]);
        $this->assertSame('CD00122', $doublon->ins);
        $this->post('/patients', $this->donnees(['ins' => 'CD-00122']))->assertSessionHasErrors('ins');

        $this->post("/patients/{$garde->id}/fusionner", ['doublon_id' => $doublon->id])->assertSessionHasNoErrors();
        $this->assertSame('CD00122', $garde->fresh()->ins);
        $this->assertNotNull($garde->fresh()->ins_verifie_le);
    }
}
