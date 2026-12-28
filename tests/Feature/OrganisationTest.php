<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Tests\Feature;

use App\Models\Chambre;
use App\Models\Garde;
use App\Models\Hebergement;
use App\Models\License;
use App\Models\Patient;
use App\Models\RendezVous;
use App\Support\AlerteErreur;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;
use RuntimeException;

class OrganisationTest extends HospitalTestCase
{
    private function rdv(int $medecin, array $plus = [], string $tel = '0991234567'): RendezVous
    {
        $patient = Patient::create(['nom_pat' => 'Ilunga Rose', 'age_pat' => 30, 'adresse_pat' => 'x', 'tel_pat' => $tel, 'type_pat' => 'Privé', 'proprietaite_id' => $this->hopitalA->id]);

        return RendezVous::create(['patient_id' => $patient->id, 'medecin_id' => $medecin, 'date_heure' => now()->addHours(5), 'motif' => 'Contrôle VIH', 'statut' => 'Planifié', 'proprietaite_id' => $this->hopitalA->id, ...$plus]);
    }

    public function test_rappels_par_sms(): void
    {
        $rdv = $this->rdv($this->utilisateur('Médecin', $this->hopitalA)->id);
        $this->rdv($rdv->medecin_id, ['statut' => 'Annulé']);
        $this->rdv($rdv->medecin_id, ['date_heure' => now()->addDays(3)]);
        $this->rdv($rdv->medecin_id, [], 'inconnu');

        Http::fake(['sms.test/*' => Http::sequence()->pushStatus(500)->push([])->push([])]);
        $this->artisan('rendezvous:rappels')->assertSuccessful();
        Http::assertNothingSent(); // aucun fournisseur configuré

        config(['sms.driver' => 'http', 'sms.url' => 'https://sms.test/envoi', 'sms.jeton' => 'j']);
        $this->artisan('rendezvous:rappels')->assertFailed();
        $this->assertNull($rdv->fresh()->rappel_sms_le);
        $this->artisan('rendezvous:rappels')->assertSuccessful();
        $this->artisan('rendezvous:rappels')->assertSuccessful();
        Http::assertSentCount(2);
        Http::assertSent(fn ($r) => $r['to'] === '+243991234567' && str_contains($r['message'], 'rappel de votre rendez-vous') && ! str_contains($r['message'], 'VIH'));

        $rdv->fresh()->update(['date_heure' => now()->addHours(8)]);
        $this->artisan('rendezvous:rappels')->assertSuccessful();
        Http::assertSentCount(3);
    }

    public function test_une_absence_bloque_les_rendez_vous(): void
    {
        $medecin = $this->utilisateur('Médecin', $this->hopitalA);
        $rdv = $this->rdv($medecin->id);
        $this->actingAs($this->utilisateur('Admin', $this->hopitalA));
        $absence = ['user_id' => $medecin->id, 'type' => 'Absence', 'debut' => now()->toDateTimeString(), 'fin' => now()->addDay()->toDateTimeString(), 'semaines' => 2];
        $this->post('/gardes', $absence)->assertSessionHas('warning');
        $this->assertSame(2, Garde::count());
        $this->get('/gardes')->assertInertia(fn (Assert $p) => $p->has('gardes.0.user'));

        $corps = ['patient_id' => $rdv->patient_id, 'medecin_id' => $medecin->id, 'date_heure' => now()->addHours(6)->toDateTimeString(), 'motif' => 'x', 'statut' => 'Planifié'];
        $this->postJson('/rendezvous', $corps)->assertUnprocessable()->assertJsonValidationErrors('date_heure');
        $this->patchJson("/rendezvous/{$rdv->id}/move", ['date_heure' => now()->addHours(2)->toDateTimeString()])->assertUnprocessable();
        $this->postJson('/rendezvous', [...$corps, 'date_heure' => now()->addDays(2)->toDateTimeString()])->assertOk();

        $autre = $this->utilisateur('Médecin', $this->hopitalB);
        $this->post('/gardes', [...$absence, 'user_id' => $autre->id])->assertSessionHasErrors('user_id');
        $this->actingAs($medecin)->post('/gardes', $absence)->assertForbidden();
    }

    public function test_rapport_mensuel(): void
    {
        $this->travelTo('2026-04-30 12:00');
        $this->actingAs($this->utilisateur('Comptable', $this->hopitalA));
        Chambre::factory()->create(['numero' => 1, 'capacite' => 2]);
        // Du 28 mars au 11 avril : 10 nuits en avril, sur 2 lits et 30 nuits.
        Hebergement::create(['dateCreation' => '2026-03-28', 'dateSortie' => '2026-04-11', 'numF' => 'F', 'nomComplet' => 'A', 'numero' => '1', 'localisation' => 'A', 'motif' => 'x']);
        $this->post('/factures', ['date_facture' => '2026-04-02', 'nom_patient' => 'A', 'devise' => 'USD', 'lignes' => [
            ['categorie' => 'Consultation', 'libelle' => 'C', 'quantite' => 1, 'prix_unitaire' => 20], ['categorie' => 'Acte', 'libelle' => 'P', 'quantite' => 2, 'prix_unitaire' => 5],
        ]])->assertSessionHasNoErrors();

        $this->get('/rapports?mois=2026-04')->assertInertia(fn (Assert $p) => $p
            ->where('rapport.facture_par_service.0', ['service' => 'Consultation', 'devise' => 'USD', 'total' => 20])
            ->where('rapport.occupation.nuits_occupees', 10)->where('rapport.occupation.nuits_possibles', 60)
            ->where('rapport.impayes.patients.0.total', 30)->where('rapport.impayes.factures.0.jours', 28));
        $this->get('/rapports/export?mois=2026-04')->assertOk();
        $this->get('/rapports?mois=2027-01')->assertInertia(fn (Assert $p) => $p->where('rapport.occupation.taux', null));
        $this->actingAs($this->utilisateur('Réceptionniste', $this->hopitalA))->get('/rapports')->assertForbidden();
    }

    public function test_limites_de_la_licence(): void
    {
        License::create(['key' => 'K', 'status' => 'active', 'max_users' => 2, 'max_patients' => 1, 'proprietaite_id' => $this->hopitalA->id]);
        $this->actingAs($this->utilisateur('Admin', $this->hopitalA));
        $agent = fn (string $n) => ['dateCreation' => '2026-01-01', 'noms' => $n, 'email' => "{$n}@test.cd", 'telephone' => '1', 'adresse' => 'x', 'categorie' => 'Infirmier', 'qualification' => 'A1', 'etatcivil' => 'Célibataire', 'nombreEnfant' => 0];

        $this->post('/agents', $agent('a'))->assertSessionHasNoErrors();
        $this->post('/agents', $agent('b'))->assertSessionHasErrors('email');

        // Un patient n'est jamais refusé pour une question de licence.
        foreach (['Un', 'Deux'] as $nom) {
            $this->post('/patients', ['nom_pat' => $nom, 'age_pat' => 1, 'adresse_pat' => 'x', 'tel_pat' => '1', 'type_pat' => 'Privé'])->assertSessionHasNoErrors();
        }
        $this->get('/dashboard')->assertInertia(fn (Assert $p) => $p->where('licenseInfo.usage.patients', ['utilise' => 2, 'limite' => 1]));
        $this->get('/license')->assertOk();
    }

    public function test_sauvegarde_refusee_sans_mot_de_passe(): void
    {
        config(['sauvegarde.mot_de_passe' => 'court']);
        $this->artisan('sauvegarde:base')->assertFailed();
        $this->artisan('sauvegarde:tester')->assertFailed();
    }

    public function test_alerte_d_erreur_sans_donnees_de_patient(): void
    {
        config(['alertes.email' => 'technique@test.cd', 'mail.default' => 'array']);
        $e = new RuntimeException('Patient Ilunga Rose introuvable');
        AlerteErreur::envoyer($e);
        AlerteErreur::envoyer($e);

        $messages = Mail::mailer('array')->getSymfonyTransport()->messages();
        $this->assertCount(1, $messages);
        $texte = $messages[0]->getOriginalMessage()->getTextBody();
        $this->assertStringContainsString('RuntimeException', $texte);
        $this->assertStringNotContainsString('Ilunga', $texte);
    }
}
