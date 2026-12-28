<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Soins\Tests;

use Inertia\Testing\AssertableInertia as Assert;
use Modules\Patients\Models\Patient;
use Modules\Soins\Models\Fiche;
use Modules\Soins\Models\Ordonnance;
use Tests\Feature\HospitalTestCase;

class SoinsTest extends HospitalTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs($this->utilisateur('Admin', $this->hopitalA));
    }

    private function patient(array $plus = []): Patient
    {
        return Patient::create(['nom_pat' => 'Mbuyi Anne', 'age_pat' => 25, 'adresse_pat' => 'x', 'tel_pat' => '0', 'type_pat' => 'Privé', 'proprietaite_id' => $this->hopitalA->id, ...$plus]);
    }

    private function prescription(Patient $patient, array $lignes, array $plus = []): array
    {
        return [
            'patient_id' => $patient->id, 'nom_medecin' => 'Dr. K', 'datedes' => now()->toDateString(),
            'lignes' => array_map(fn ($l) => ['dose' => '1', 'frequence' => '3 fois par jour', 'duree' => '3 jours', 'quantite' => 9, ...$l], $lignes), ...$plus,
        ];
    }

    public function test_modifier_puis_supprimer_une_fiche(): void
    {
        $patient = Patient::factory()->create(['proprietaite_id' => $this->hopitalA->id]);
        $fiche = Fiche::factory()->create(['proprietaite_id' => $this->hopitalA->id, 'numP' => $patient->id]);

        $this->get(route('fiches.edit', ['fiche' => $fiche->id]))
            ->assertInertia(fn (Assert $page) => $page->where('fiche.id', $fiche->id));

        $this->put(route('fiches.update', ['fiche' => $fiche->id]), [
            ...$fiche->only(['numF', 'nomComplet', 'age', 'adresse', 'taille', 'numP']),
            'dateCreation' => '2026-05-01', 'poids' => 71, 'temperature' => 38.5,
        ])->assertSessionHasNoErrors();
        $this->assertEquals(38.5, $fiche->refresh()->temperature);

        $this->delete(route('fiches.destroy', ['fiche' => $fiche->id]));
        $this->assertSoftDeleted($fiche);
    }

    public function test_l_ordonnance_porte_l_identite_de_l_hopital(): void
    {
        $ordonnance = Ordonnance::factory()->create(['nom_medecin' => 'Dr. Kabila']);

        $this->get("/ordonnances/{$ordonnance->id}/pdf")->assertOk()->assertHeader('content-type', 'application/pdf');
        $html = view('soins::ordonnance', ['ordonnance' => $ordonnance, 'hopital' => $this->hopitalA, 'medecin' => 'Dr. Kabila'])->render();
        $this->assertStringContainsString('Hôpital A', $html);
        $this->assertStringNotContainsString('HOPITAL DE LA PAIX', $html);
    }

    public function test_alerte_d_allergie_a_confirmer(): void
    {
        $this->actingAs($this->utilisateur('Médecin', $this->hopitalA));
        $corps = $this->prescription($this->patient(['allergies' => 'Allergique aux pénicillines']), [['medicament' => 'Amoxicilline 500 mg']]);

        $this->post('/ordonnances', $corps)->assertSessionHasErrors('allergie');
        $this->post('/ordonnances', $this->prescription(Patient::first(), [['medicament' => 'Quinine']]))->assertSessionHasNoErrors();
        $this->post('/ordonnances', [...$corps, 'allergie_confirmee' => true])->assertSessionHasNoErrors();

        $ordonnance = Ordonnance::latest('id')->first();
        $this->assertStringContainsString('Amoxicilline', $ordonnance->alerte_allergie);
        $this->assertStringContainsString('3 fois par jour, pendant 3 jours', $ordonnance->medicaments);
        $this->get("/ordonnances/{$ordonnance->id}/edit")->assertOk();
        $this->get("/ordonnances/{$ordonnance->id}/pdf")->assertOk();
    }
}
