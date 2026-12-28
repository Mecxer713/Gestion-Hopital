<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Portail\Tests;

use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Mecxer713\GoPay\Facades\GoPay;
use Modules\Confidentialite\Models\AccesDossier;
use Modules\Confidentialite\Models\Consentement;
use Modules\Facturation\Models\Facture;
use Modules\Laboratoire\Models\ExamenLabo;
use Modules\Patients\Models\Patient;
use Modules\Portail\Models\LienPatient;
use Tests\Feature\HospitalTestCase;

class PortailTest extends HospitalTestCase
{
    private Patient $patient;

    protected function setUp(): void
    {
        parent::setUp();
        $this->patient = Patient::factory()->create(['proprietaite_id' => $this->hopitalA->id, 'date_naissance' => '1990-05-02', 'tel_pat' => '0991234567']);
        config(['sms.driver' => 'http', 'sms.url' => 'https://sms.test', 'sms.champs' => ['destinataire' => 'to', 'message' => 'text', 'expediteur' => 'from'], 'gopay.api_key' => 'x']);
        Http::fake(['sms.test' => Http::response()]);
    }

    private function accorder(): void
    {
        Consentement::create(['proprietaite_id' => $this->hopitalA->id, 'patient_id' => $this->patient->id, 'objet' => 'EnLigne', 'accorde' => true, 'mode' => 'Oral']);
    }

    /** Crée un lien et rend son adresse, comme le reçoit le patient. */
    private function lien(string $role, string $document, bool $sms = false): string
    {
        $this->actingAs($this->utilisateur($role, $this->hopitalA))->post("/liens-patient/{$this->patient->id}", ['document' => $document, 'sms' => $sms])->assertSessionHasNoErrors();
        $adresse = session('identifiants')['lien'];
        auth()->logout();
        $this->flushSession();

        return $adresse;
    }

    public function test_facture_par_sms_puis_paiement(): void
    {
        $facture = Facture::factory()->create(['proprietaite_id' => $this->hopitalA->id, 'patient_id' => $this->patient->id, 'montant_total' => 100, 'part_entreprise' => 0, 'montant_paye' => 0, 'statut' => 'En attente', 'devise' => 'USD']);
        $document = "facture:{$facture->id}";
        $this->actingAs($this->utilisateur('Comptable', $this->hopitalA))->post("/liens-patient/{$this->patient->id}", ['document' => $document])->assertSessionHasErrors('document');
        $this->accorder();
        $adresse = $this->lien('Comptable', $document, true);
        Http::assertSent(fn ($r) => $r['to'] === '+243991234567' && str_contains($r['text'], $adresse) && ! str_contains($r['text'], $this->patient->nom_pat));
        $this->assertStringNotContainsString(basename($adresse), json_encode(LienPatient::withoutGlobalScopes()->sole()->getAttributes()));

        $this->get($adresse)->assertOk()->assertHeader('x-robots-tag', 'noindex, nofollow')->assertInertia(fn (Assert $p) => $p->where('naissance', true)->missing('document'));
        $this->get("{$adresse}/pdf")->assertRedirect($adresse);
        $this->post($adresse, ['reponse' => '1991-01-01'])->assertSessionHasErrors('reponse');
        $this->post($adresse, ['reponse' => '1990-05-02'])->assertSessionHasNoErrors();
        $this->get($adresse)->assertInertia(fn (Assert $p) => $p->where('document.payer.montant', 100));
        $this->get("{$adresse}/pdf")->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertSame('Le patient, par son lien', AccesDossier::withoutGlobalScopes()->latest('id')->first()->acteur);

        GoPay::shouldReceive('checkPayment')->andThrow(new \RuntimeException('panne'));
        GoPay::shouldReceive('initPayment')->once()->andThrow(new \RuntimeException('panne'));
        $this->post("{$adresse}/paiement", ['telephone' => '0991234567'])->assertSessionHasErrors('telephone');

        $this->travel(21)->minutes();
        $this->get($adresse)->assertInertia(fn (Assert $p) => $p->missing('document'));
        $this->travel(8)->days();
        $this->get($adresse)->assertInertia(fn (Assert $p) => $p->where('invalide', true)->missing('hopital'));
    }

    public function test_un_lien_se_bloque_et_seul_un_medecin_envoie_un_resultat(): void
    {
        $this->accorder();
        $examen = ExamenLabo::forceCreate(['proprietaite_id' => $this->hopitalA->id, 'patient_id' => $this->patient->id, 'type_examen' => 'NFS', 'statut' => 'En attente', 'num_examen' => 'EX-1']);
        $envoyer = fn (string $role) => $this->actingAs($this->utilisateur($role, $this->hopitalA))->post("/liens-patient/{$this->patient->id}", ['document' => "examen:{$examen->id}"]);
        $envoyer('Médecin')->assertSessionHasErrors('document'); // pas encore terminé
        $examen->update(['statut' => 'Terminé', 'valide_le' => now()]);
        $envoyer('Comptable')->assertSessionHasErrors('document');

        $adresse = $this->lien('Médecin', "examen:{$examen->id}");
        foreach (range(1, 5) as $i) {
            $this->post($adresse, ['reponse' => '2000-01-01']);
        }
        $this->post($adresse, ['reponse' => '1990-05-02']);
        $this->get($adresse)->assertInertia(fn (Assert $p) => $p->where('invalide', true));
        $this->assertSame('Bloqué', LienPatient::withoutGlobalScopes()->first()->etat);
    }
}
