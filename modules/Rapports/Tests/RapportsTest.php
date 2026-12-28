<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Rapports\Tests;

use Inertia\Testing\AssertableInertia as Assert;
use Modules\Hospitalisation\Models\Chambre;
use Modules\Hospitalisation\Models\Hebergement;
use Tests\Feature\HospitalTestCase;

class RapportsTest extends HospitalTestCase
{
    public function test_rapport_mensuel(): void
    {
        $this->travelTo('2026-04-30 12:00');
        $this->actingAs($this->utilisateur('Admin', $this->hopitalA));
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
        $this->actingAs($this->utilisateur('Comptable', $this->hopitalA))->get('/rapports?mois=2026-04')->assertInertia(fn (Assert $p) => $p->where('rapport.occupation', null)->where('rapport.impayes.patients.0.total', 30));
        $this->actingAs($this->utilisateur('Réceptionniste', $this->hopitalA))->get('/rapports')->assertForbidden();
    }
}
