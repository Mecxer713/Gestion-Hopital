<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Bloc\Tests;

use Modules\Bloc\Models\Intervention;
use Modules\Bloc\Models\SalleBloc;
use Modules\Facturation\Models\ActeFacturable;
use Modules\Patients\Models\Patient;
use Tests\Feature\HospitalTestCase;

class BlocTest extends HospitalTestCase
{
    public function test_du_programme_au_compte_rendu_signe(): void
    {
        [$patient, $autre] = Patient::factory(2)->create(['proprietaite_id' => $this->hopitalA->id])->all();
        $chirurgien = $this->utilisateur('Médecin', $this->hopitalA);
        $anesthesiste = $this->utilisateur('Médecin', $this->hopitalA);
        $infirmier = $this->utilisateur('Infirmier', $this->hopitalA);
        $this->actingAs($this->utilisateur('Admin', $this->hopitalA))->post('/salles-bloc', ['nom' => 'Bloc 1', 'actif' => true])->assertSessionHasNoErrors();
        SalleBloc::create(['proprietaite_id' => $this->hopitalA->id, 'nom' => 'Bloc 2', 'actif' => true]);
        [$s1, $s2] = SalleBloc::orderBy('nom')->get()->all();
        $heure = fn (int $h, int $m = 0) => now()->addDays(2)->setTime($h, $m)->format('Y-m-d H:i');
        $base = ['patient_id' => $patient->id, 'intitule' => 'Appendicectomie', 'type' => 'Chirurgie générale', 'salle_id' => $s1->id, 'chirurgien_id' => $chirurgien->id, 'debut' => $heure(9), 'duree' => 90, 'equipe' => [['user_id' => $anesthesiste->id, 'fonction' => 'Anesthésiste']]];

        $this->actingAs($chirurgien)->post('/bloc', $base)->assertRedirect()->assertSessionHasNoErrors();
        $i = Intervention::sole();
        // Salle, chirurgien, équipe et patient ne sont jamais à deux endroits, ni au bloc ni en consultation.
        $suite = [...$base, 'patient_id' => $autre->id, 'debut' => $heure(10)];
        $this->post('/bloc', [...$suite, 'chirurgien_id' => $infirmier->id, 'equipe' => []])->assertSessionHasErrors('salle_id');
        $this->post('/bloc', [...$suite, 'salle_id' => $s2->id, 'equipe' => []])->assertSessionHasErrors('chirurgien_id');
        $this->post('/bloc', [...$suite, 'salle_id' => $s2->id, 'chirurgien_id' => $infirmier->id])->assertSessionHasErrors('equipe');
        $this->actingAs($this->utilisateur('Réceptionniste', $this->hopitalA))->post('/rendezvous', ['patient_id' => $autre->id, 'medecin_id' => $anesthesiste->id, 'date_heure' => $heure(9, 30), 'motif' => 'x'])->assertSessionHasErrors();
        $this->actingAs($chirurgien)->put("/bloc/{$i->id}", [...$base, 'partie' => 'programme', 'debut' => $heure(9, 30)])->assertSessionHasNoErrors();

        // La liste de contrôle commande chaque étape.
        $this->post("/bloc/{$i->id}/commencer")->assertSessionHasErrors('controle');
        $this->actingAs($infirmier)->post("/bloc/{$i->id}/controle/anesthesie", ['points' => [0, 1]])->assertSessionHasErrors('controle');
        $this->post("/bloc/{$i->id}/controle/anesthesie", ['points' => range(0, 6)])->assertSessionHasNoErrors();
        $this->post("/bloc/{$i->id}/commencer")->assertForbidden();
        $this->actingAs($chirurgien)->post("/bloc/{$i->id}/commencer")->assertSessionHasNoErrors();
        $this->post("/bloc/{$i->id}/controle/sortie", ['points' => range(0, 4)])->assertSessionHasErrors('controle');
        $this->post("/bloc/{$i->id}/controle/incision", ['points' => range(0, 5)])->assertSessionHasNoErrors();
        $this->post("/bloc/{$i->id}/terminer")->assertSessionHasErrors('controle');
        $this->post("/bloc/{$i->id}/controle/sortie", ['points' => range(0, 4)])->assertSessionHasNoErrors();
        $this->post("/bloc/{$i->id}/terminer", ['consignes' => 'Surveiller la température'])->assertSessionHasNoErrors();
        $this->assertSame('Appendicectomie', ActeFacturable::sole()->libelle);

        $this->post("/bloc/{$i->id}/valider")->assertSessionHasErrors('validation');
        $this->put("/bloc/{$i->id}", ['partie' => 'compte_rendu', 'compte_rendu' => 'Sans incident'])->assertSessionHasNoErrors();
        $this->post("/bloc/{$i->id}/valider")->assertSessionHasNoErrors();
        $this->put("/bloc/{$i->id}", ['partie' => 'compte_rendu', 'compte_rendu' => 'Autre'])->assertSessionHasErrors('validation');
        $this->post("/bloc/{$i->id}/avenants", ['motif' => 'Oubli', 'texte' => 'Drain posé'])->assertSessionHasNoErrors();
        $this->get("/bloc/{$i->id}")->assertOk();
        $this->get('/bloc?semaine='.now()->addDays(2)->toDateString())->assertOk()->assertSee('Appendicectomie');
        $this->actingAs($this->utilisateur('Médecin', $this->hopitalB))->get("/bloc/{$i->id}")->assertNotFound();
    }
}
