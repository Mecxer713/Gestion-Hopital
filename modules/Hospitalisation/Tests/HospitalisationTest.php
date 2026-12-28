<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Hospitalisation\Tests;

use Inertia\Testing\AssertableInertia as Assert;
use Modules\Facturation\Models\Facture;
use Modules\Hospitalisation\Models\Chambre;
use Modules\Hospitalisation\Models\Hebergement;
use Modules\Patients\Models\Patient;
use Modules\Soins\Models\Fiche;
use Tests\Feature\HospitalTestCase;

class HospitalisationTest extends HospitalTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs($this->utilisateur('Admin', $this->hopitalA));
    }

    private function chambre(int $numero, int $capacite): Chambre
    {
        return Chambre::factory()->create(['numero' => $numero, 'capacite' => $capacite, 'etat' => false, 'prix_journalier' => 10]);
    }

    private function admission(Fiche $fiche, Chambre $chambre): array
    {
        return ['dateCreation' => '2026-01-01', 'numF' => $fiche->numF, 'chambre_id' => $chambre->id, 'motif' => 'Observation'];
    }

    private function patient(array $plus = []): Patient
    {
        return Patient::create(['nom_pat' => 'Mukendi Paul', 'age_pat' => 40, 'adresse_pat' => 'x', 'tel_pat' => '0', 'type_pat' => 'Privé', 'proprietaite_id' => $this->hopitalA->id, ...$plus]);
    }

    public function test_admission_transfert_et_sortie_suivent_la_capacite(): void
    {
        [$a, $b] = [$this->chambre(2, 1), $this->chambre(3, 1)];
        [$f1, $f2] = Fiche::factory(2)->create()->all();

        $this->post('/hebergements', $this->admission($f1, $a))->assertSessionHasNoErrors();
        $this->assertTrue((bool) $a->fresh()->etat);
        $this->post('/hebergements', $this->admission($f2, $a))->assertSessionHasErrors('chambre_id');
        $this->post('/hebergements', $this->admission($f1, $b))->assertSessionHasErrors('numF');
        $this->get('/dashboard')->assertInertia(fn (Assert $p) => $p->where('stats.lits_total', 2)->where('stats.lits_occupes', 1));

        $sejour = Hebergement::firstOrFail();
        $this->assertSame($f1->nomComplet, $sejour->nomComplet);
        $this->put("/hebergements/{$sejour->id}", $this->admission($f1, $b))->assertSessionHasNoErrors();
        $this->assertFalse((bool) $a->fresh()->etat);
        $this->assertTrue((bool) $b->fresh()->etat);
        $this->delete("/chambres/{$b->id}")->assertSessionHas('error');

        $this->patch("/hebergements/{$sejour->id}/sortie", ['issue' => 'Guéri ou amélioré'])->assertSessionHas('success');
        $this->assertSame('Guéri ou amélioré', $sejour->fresh()->issue);
        $this->assertFalse((bool) $b->fresh()->etat);
        $this->get('/dashboard')->assertInertia(fn (Assert $p) => $p->where('stats.lits_occupes', 0));
    }

    public function test_sejour_facture_par_chambre_et_par_nuit(): void
    {
        $this->actingAs($this->utilisateur('Réceptionniste', $this->hopitalA));
        $patient = $this->patient();
        Fiche::create(['proprietaite_id' => $this->hopitalA->id, 'numF' => 'F1', 'numP' => $patient->id, 'nomComplet' => $patient->nom_pat, 'age' => 40, 'adresse' => 'x', 'dateCreation' => now()->toDateString(), 'poids' => 70, 'temperature' => 37, 'taille' => 1.7]);
        $chambre = fn (int $n, $prix) => Chambre::create(['numero' => $n, 'localisation' => 'A', 'capacite' => 1, 'etat' => false, 'prix_journalier' => $prix, 'proprietaite_id' => $this->hopitalA->id]);
        $a = $chambre(1, 10);
        $b = $chambre(2, 30);
        $corps = fn ($c, $entree) => ['numF' => 'F1', 'dateCreation' => $entree, 'chambre_id' => $c->id, 'motif' => 'Palu'];

        $entree = now()->toDateString();
        $this->post('/hebergements', $corps($a, $entree))->assertSessionHasNoErrors();
        $sejour = Hebergement::first();
        $a->update(['prix_journalier' => 99]); // le prix du jour de l'admission reste
        $this->travel(2)->days();
        $this->put("/hebergements/{$sejour->id}", $corps($b, $entree))->assertSessionHasNoErrors();
        $this->travel(3)->days();
        $this->patch("/hebergements/{$sejour->id}/sortie")->assertSessionHas('success');

        $facture = Facture::first();
        $this->assertEquals([110, $patient->id], [$facture->montant_total, $facture->patient_id]);
        $this->delete("/hebergements/{$sejour->id}")->assertSessionHasErrors('hebergement');
        $this->post("/hebergements/{$sejour->id}/facturer")->assertSessionHasErrors('hebergement');

        // Sans prix : la sortie est enregistrée, la facture attend le prix.
        $c = $chambre(3, null);
        $this->post('/hebergements', $corps($c, now()->toDateString()))->assertSessionHasNoErrors();
        $autre = Hebergement::latest('id')->first();
        $this->patch("/hebergements/{$autre->id}/sortie")->assertSessionHas('warning');
        $c->update(['prix_journalier' => 15]);
        $this->post("/hebergements/{$autre->id}/facturer")->assertSessionHas('success');
        $this->assertEquals(15, Facture::latest('id')->first()->montant_total);
    }
}
