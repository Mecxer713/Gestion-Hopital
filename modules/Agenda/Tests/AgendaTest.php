<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Agenda\Tests;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\Agenda\Jobs\SendAppointmentReminderEmail;
use Modules\Agenda\Mail\AppointmentReminder;
use Modules\Agenda\Models\Garde;
use Modules\Agenda\Models\RendezVous;
use Modules\Patients\Models\Patient;
use Tests\Feature\HospitalTestCase;

class AgendaTest extends HospitalTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs($this->utilisateur('Admin', $this->hopitalA));
    }

    private function rendezVous(Patient $patient): RendezVous
    {
        return RendezVous::factory()->create([
            'patient_id' => $patient->id, 'medecin_id' => auth()->id(), 'statut' => 'Planifié',
            'date_heure' => '2026-05-01 09:00:00', 'date_heure_fin' => '2026-05-01 09:45:00',
        ]);
    }

    private function rdv(int $medecin, array $plus = [], string $tel = '0991234567'): RendezVous
    {
        $patient = Patient::create(['nom_pat' => 'Ilunga Rose', 'age_pat' => 30, 'adresse_pat' => 'x', 'tel_pat' => $tel, 'type_pat' => 'Privé', 'proprietaite_id' => $this->hopitalA->id]);

        return RendezVous::create(['patient_id' => $patient->id, 'medecin_id' => $medecin, 'date_heure' => now()->addHours(5), 'motif' => 'Contrôle VIH', 'statut' => 'Planifié', 'proprietaite_id' => $this->hopitalA->id, ...$plus]);
    }

    public function test_deplacer_un_rendez_vous_garde_sa_duree(): void
    {
        $rdv = $this->rendezVous(Patient::factory()->create());

        $this->patchJson("/rendezvous/{$rdv->id}/move", ['date_heure' => '2026-05-02T14:00'])
            ->assertJson(['start' => '2026-05-02T14:00:00', 'end' => '2026-05-02T14:45:00']);
    }

    public function test_l_agenda_accepte_tous_ses_statuts(): void
    {
        $rdv = $this->rendezVous(Patient::factory()->create());

        foreach (RendezVous::STATUTS as $statut) {
            $rdv->update(['statut' => $statut]);
            $this->assertDatabaseHas('rendez_vouses', ['id' => $rdv->id, 'statut' => $statut]);
        }
    }

    public function test_rappel_envoye_au_patient_avec_la_bonne_date(): void
    {
        Queue::fake();
        $rdv = $this->rendezVous(Patient::factory()->create());
        $this->postJson("/rendezvous/{$rdv->id}/remind")->assertUnprocessable();
        Queue::assertNothingPushed();

        $rdv->patient->update(['email' => 'patient@hopital.cd']);
        $this->postJson("/rendezvous/{$rdv->id}/remind")->assertOk();
        Queue::assertPushed(SendAppointmentReminderEmail::class);

        Mail::fake();
        (new SendAppointmentReminderEmail($rdv->fresh()))->handle();
        Mail::assertSent(AppointmentReminder::class, fn ($m) => $m->hasTo('patient@hopital.cd')
            && str_contains($m->render(), '01/05/2026') && str_contains($m->render(), '09:00'));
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
}
