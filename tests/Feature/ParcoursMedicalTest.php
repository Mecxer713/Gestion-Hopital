<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Tests\Feature;

use App\Exports\PatientsExport;
use App\Jobs\SendAppointmentReminderEmail;
use App\Mail\AppointmentReminder;
use App\Models\Chambre;
use App\Models\ExamenLabo;
use App\Models\Fiche;
use App\Models\Hebergement;
use App\Models\Ordonnance;
use App\Models\Patient;
use App\Models\Produit;
use App\Models\Reception;
use App\Models\RendezVous;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;
use Maatwebsite\Excel\Excel as Format;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;

class ParcoursMedicalTest extends HospitalTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs($this->utilisateur('Admin', $this->hopitalA));
    }

    public function test_creer_un_patient_et_l_exporter(): void
    {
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

        $this->patch("/hebergements/{$sejour->id}/sortie")->assertSessionHas('success');
        $this->assertFalse((bool) $b->fresh()->etat);
        $this->get('/dashboard')->assertInertia(fn (Assert $p) => $p->where('stats.lits_occupes', 0));
    }

    public function test_examen_de_laboratoire_avec_resultats(): void
    {
        $patient = Patient::factory()->create();
        $donnees = ['num_examen' => 'EX-1', 'patient_id' => $patient->id, 'type_examen' => 'Biochimie', 'statut' => 'En attente'];
        $this->post('/labo', $donnees)->assertSessionHasNoErrors();
        $examen = ExamenLabo::firstOrFail();

        $this->put("/labo/{$examen->id}", [
            ...$donnees, 'statut' => 'Terminé',
            'resultats' => [['parametre' => 'Glycémie', 'valeur' => '0.95', 'unite' => 'g/L', 'valeur_reference' => '0.70-1.10', 'interpretation' => '']],
        ])->assertSessionHasNoErrors();

        $this->get("/labo/{$examen->id}/edit")->assertInertia(fn (Assert $p) => $p
            ->where('examen.statut', 'Terminé')->where('examen.resultats.0.parametre', 'Glycémie'));
        $this->delete("/labo/{$examen->id}")->assertRedirect('/labo');
        $this->assertSoftDeleted($examen);
    }

    public function test_la_reception_corrige_le_stock_meme_si_le_produit_change(): void
    {
        $p1 = Produit::factory()->create(['quantite' => '10']);
        $p2 = Produit::factory()->create(['quantite' => '5']);
        $donnees = fn (Produit $p, int $qte) => [
            'num_reception' => 1, 'num_produit' => $p->id_prod, 'nom_produit' => 'X', 'qte_commande' => 20,
            'qte_receptionne' => $qte, 'unite_mesure' => 'Boîte', 'prix_total' => 10,
        ];

        $this->post('/receptions', $donnees($p1, 20))->assertSessionHas('success');
        $this->assertEquals(30, $p1->fresh()->quantite);

        $this->put('/receptions/' . Reception::first()->id, $donnees($p2, 7));
        $this->assertEquals([10, 12], [$p1->fresh()->quantite, $p2->fresh()->quantite]);

        $this->delete('/receptions/' . Reception::first()->id);
        $this->assertEquals(5, $p2->fresh()->quantite);
    }

    public function test_commande_au_centime_et_total_calcule(): void
    {
        $this->postJson('/commandes', [
            'num_cmd' => 'C1', 'date_creation' => '2026-01-01', 'num_produit' => 'P', 'nom_produit' => 'X',
            'prix_unit' => 2.5, 'qte' => 3, 'unite_mesure' => 'Boîte', 'prix_total' => '1',
        ])->assertRedirect('/commandes');
        $this->assertDatabaseHas('commandes', ['num_cmd' => 'C1', 'prix_total' => '7.5']);
    }

    public function test_alertes_de_stock(): void
    {
        Produit::factory()->create(['quantite' => '9', 'seuil_min' => '10', 'date_expiration' => now()->addYear()->toDateString()]);
        Produit::factory()->create(['quantite' => '90', 'seuil_min' => '10', 'date_expiration' => now()->subDay()->toDateString()]);

        $this->get('/dashboard')->assertInertia(fn (Assert $p) => $p
            ->where('alertes_stock.stock_faible', 1)->where('alertes_stock.perimes', 1));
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

    public function test_l_ordonnance_porte_l_identite_de_l_hopital(): void
    {
        $ordonnance = Ordonnance::factory()->create(['nom_medecin' => 'Dr. Kabila']);

        $this->get("/ordonnances/{$ordonnance->id}/pdf")->assertOk()->assertHeader('content-type', 'application/pdf');
        $html = view('pdf.ordonnance', ['ordonnance' => $ordonnance, 'hopital' => $this->hopitalA, 'medecin' => 'Dr. Kabila'])->render();
        $this->assertStringContainsString('Hôpital A', $html);
        $this->assertStringNotContainsString('HOPITAL DE LA PAIX', $html);
    }

    private function chambre(int $numero, int $capacite): Chambre
    {
        return Chambre::factory()->create(['numero' => $numero, 'capacite' => $capacite, 'etat' => false, 'prix_journalier' => 10]);
    }

    private function admission(Fiche $fiche, Chambre $chambre): array
    {
        return ['dateCreation' => '2026-01-01', 'numF' => $fiche->numF, 'chambre_id' => $chambre->id, 'motif' => 'Observation'];
    }

    private function rendezVous(Patient $patient): RendezVous
    {
        return RendezVous::factory()->create([
            'patient_id' => $patient->id, 'medecin_id' => auth()->id(), 'statut' => 'Planifié',
            'date_heure' => '2026-05-01 09:00:00', 'date_heure_fin' => '2026-05-01 09:45:00',
        ]);
    }
}
