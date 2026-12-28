<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\RH\Tests;

use Inertia\Testing\AssertableInertia as Assert;
use Modules\Administration\Models\Agent;
use Modules\Agenda\Models\Garde;
use Modules\Patients\Models\Patient;
use Modules\RH\Models\Conge;
use Modules\RH\Models\Contrat;
use Tests\Feature\HospitalTestCase;

class RHTest extends HospitalTestCase
{
    public function test_un_conge_accorde_ferme_l_agenda(): void
    {
        $medecin = $this->utilisateur('Médecin', $this->hopitalA);
        $rh = $this->utilisateur('Responsable RH', $this->hopitalA);
        $agent = Agent::create(['proprietaite_id' => $this->hopitalA->id, 'user_id' => $medecin->id, 'dateCreation' => today(), 'noms' => $medecin->name, 'telephone' => '1', 'adresse' => 'x', 'categorie' => 'Médecin', 'qualification' => 'x', 'etatcivil' => 'x']);
        $this->actingAs($rh)->post('/contrats', ['agent_id' => $agent->id, 'type' => 'Durée indéterminée', 'fonction' => 'Médecin', 'debut' => now()->subYears(2)->toDateString(), 'jours_conge' => 30])->assertSessionHasNoErrors();
        $this->assertSame(1, Contrat::count());

        $jour = now()->startOfYear()->addMonths(3);
        $this->travelTo($jour);
        $conge = ['type' => 'Congé annuel', 'du' => $jour->copy()->addDays(10)->toDateString(), 'au' => $jour->copy()->addDays(14)->toDateString()];
        $this->actingAs($medecin)->post('/conges', $conge)->assertSessionHasNoErrors();
        $this->post('/conges', $conge)->assertSessionHasErrors('du');
        $demande = Conge::sole();
        $this->patch("/conges/{$demande->id}", ['accorde' => true])->assertForbidden();

        $this->actingAs($rh)->patch("/conges/{$demande->id}", ['accorde' => false])->assertSessionHasErrors('reponse');
        $this->patch("/conges/{$demande->id}", ['accorde' => true])->assertSessionHasNoErrors();
        $this->patch("/conges/{$demande->id}", ['accorde' => true])->assertSessionHasErrors('conge');
        $this->assertSame('Absence', Garde::sole()->type);
        $this->actingAs($medecin)->get('/conges')->assertInertia(fn (Assert $p) => $p->where('solde.reste', 25)->has('personnes', 0));

        // Plus aucun rendez-vous pendant l'absence, puis de nouveau après l'annulation.
        $patient = Patient::factory()->create(['proprietaite_id' => $this->hopitalA->id]);
        $rdv = ['patient_id' => $patient->id, 'medecin_id' => $medecin->id, 'date_heure' => $jour->copy()->addDays(11)->setTime(10, 0)->format('Y-m-d H:i'), 'motif' => 'Contrôle'];
        $this->actingAs($this->utilisateur('Réceptionniste', $this->hopitalA))->post('/rendezvous', $rdv)->assertSessionHasErrors();
        $this->actingAs($medecin)->delete("/conges/{$demande->id}")->assertSessionHasNoErrors();
        $this->assertSame(0, Garde::count());

        // Nul ne décide de son propre congé.
        $this->actingAs($rh)->post('/conges', $conge)->assertSessionHasNoErrors();
        $this->patch('/conges/'.Conge::latest('id')->first()->id, ['accorde' => true])->assertSessionHasErrors('conge');
    }
}
