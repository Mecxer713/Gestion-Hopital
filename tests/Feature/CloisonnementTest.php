<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Tests\Feature;

use Modules\Laboratoire\Models\ExamenLabo;
use Modules\Patients\Models\Patient;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use Illuminate\Support\Facades\Broadcast;

class CloisonnementTest extends HospitalTestCase
{
    public function test_un_compte_sans_hopital_ne_voit_aucune_donnee(): void
    {
        Patient::factory()->create(['nom_pat' => 'Secret', 'proprietaite_id' => $this->hopitalA->id]);

        $this->actingAs(User::factory()->create());

        $this->assertSame(0, Patient::count());
        $this->get('/search?q=Secret')->assertInertia(fn (Assert $p) => $p->has('results', 0));
        $this->get('/dashboard')->assertInertia(fn (Assert $p) => $p->missing('stats.patients')->missing('stats.revenus')->missing('stats.consultations')->has('recent_patients', 0));
    }

    public function test_inscription_publique_desactivee_par_defaut(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register', [
            'name' => 'X', 'email' => 'x@example.com', 'password' => 'password', 'password_confirmation' => 'password',
        ])->assertNotFound();
        $this->assertGuest();
    }

    public function test_un_hopital_ne_peut_ni_ouvrir_ni_lier_le_patient_d_un_autre(): void
    {
        $patientB = Patient::factory()->create(['proprietaite_id' => $this->hopitalB->id]);
        $medecinB = $this->utilisateur('Médecin', $this->hopitalB);
        $this->actingAs($this->utilisateur('Admin', $this->hopitalA));

        $this->get("/patients/{$patientB->id}/edit")->assertNotFound();
        $this->post('/labo', [
            'num_examen' => 'EX-1', 'patient_id' => $patientB->id, 'type_examen' => 'Biochimie', 'statut' => 'En attente',
        ])->assertSessionHasErrors('patient_id');
        $this->post('/rendezvous', [
            'patient_id' => $patientB->id, 'medecin_id' => $medecinB->id, 'date_heure' => now()->addDay()->toDateTimeString(),
            'motif' => 'Suivi', 'statut' => 'Planifié',
        ])->assertSessionHasErrors(['patient_id', 'medecin_id']);
    }

    public function test_les_examens_de_laboratoire_sont_cloisonnes(): void
    {
        $patientB = Patient::factory()->create(['proprietaite_id' => $this->hopitalB->id]);
        $examen = new ExamenLabo(['num_examen' => 'EX-B', 'patient_id' => $patientB->id, 'type_examen' => 'Biochimie']);
        $examen->proprietaite_id = $this->hopitalB->id;
        $examen->save();

        $this->actingAs($this->utilisateur('Médecin', $this->hopitalA));

        $this->get('/labo')->assertInertia(fn (Assert $p) => $p->has('examens.data', 0));
        $this->get("/labo/{$examen->id}/edit")->assertNotFound();
    }

    public function test_impossible_d_ecrire_dans_un_autre_hopital(): void
    {
        $this->actingAs($this->utilisateur('Admin', $this->hopitalA));

        $patient = Patient::factory()->create(['proprietaite_id' => $this->hopitalB->id]);

        $this->assertSame($this->hopitalA->id, $patient->proprietaite_id);
    }

    public function test_deux_hopitaux_peuvent_utiliser_les_memes_numeros(): void
    {
        foreach ([$this->hopitalA, $this->hopitalB] as $hopital) {
            $this->actingAs($this->utilisateur('Admin', $hopital));
            $this->post('/chambres', ['numero' => 101, 'localisation' => 'A', 'capacite' => 2, 'etat' => false])
                ->assertSessionHasNoErrors();
            $this->post('/factures', $this->facture())->assertSessionHasNoErrors();
        }

        $this->assertSame(2, \Modules\Facturation\Models\Facture::withoutGlobalScopes()->where('num_facture', 'FAC-000001')->count());
    }

    public function test_un_admin_ne_voit_que_le_journal_de_son_hopital(): void
    {
        $adminB = $this->utilisateur('Admin', $this->hopitalB);
        $this->actingAs($adminB);
        Patient::factory()->create();

        $this->get('/audit-logs')->assertInertia(fn (Assert $p) => $p->has('logs.data', 1)->missing('logs.data.0.properties'));

        $this->actingAs($this->utilisateur('Admin', $this->hopitalA));
        $this->get('/audit-logs')->assertInertia(fn (Assert $p) => $p->has('logs.data', 0));
    }

    public function test_canal_temps_reel_reserve_a_l_hopital(): void
    {
        $canal = Broadcast::driver()->getChannels()['reception.{hospitalId}'];
        $medecin = $this->utilisateur('Médecin', $this->hopitalA);

        $this->assertTrue($canal($medecin, $this->hopitalA->id));
        $this->assertFalse($canal($medecin, $this->hopitalB->id));
    }

    private function facture(): array
    {
        return [
            'date_facture' => '2026-01-10', 'nom_patient' => 'Jean', 'devise' => 'USD',
            'lignes' => [['categorie' => 'Consultation', 'libelle' => 'Consultation', 'quantite' => 1, 'prix_unitaire' => 20]],
        ];
    }
}
