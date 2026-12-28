<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Groupe\Tests;

use App\Models\Proprietaite;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\Facturation\Models\Facture;
use Modules\Groupe\Models\Groupe;
use Modules\Patients\Models\Patient;
use Tests\Feature\HospitalTestCase;

class GroupeTest extends HospitalTestCase
{
    public function test_un_directeur_voit_les_totaux_de_ses_hopitaux_seulement(): void
    {
        $tiers = Proprietaite::factory()->create();
        foreach ([[$this->hopitalA, 100, 'USD'], [$this->hopitalB, 50, 'USD'], [$this->hopitalB, 9000, 'CDF'], [$tiers, 777, 'USD']] as [$hopital, $montant, $devise]) {
            Facture::factory()->create(['proprietaite_id' => $hopital->id, 'montant_total' => $montant, 'devise' => $devise, 'statut' => 'En attente', 'date_facture' => today()->toDateString()]);
        }
        Patient::factory()->create(['proprietaite_id' => $this->hopitalB->id, 'nom_pat' => 'Nom Secret']);
        $directeur = $this->utilisateur('Comptable', $this->hopitalA);

        $this->actingAs($directeur)->get('/groupe')->assertForbidden();
        $this->actingAs($this->utilisateur('Admin', $this->hopitalA))->get('/platform/groupes')->assertForbidden();

        $this->actingAs($this->utilisateur('SuperAdmin', null))->post('/platform/groupes', ['nom' => 'Santé Plus'])->assertSessionHasNoErrors();
        $groupe = Groupe::sole();
        $data = ['nom' => 'Santé Plus', 'hopitaux' => [$this->hopitalA->id, $this->hopitalB->id]];
        $this->put("/platform/groupes/{$groupe->id}", $data + ['directeurs' => 'inconnu@x.cd'])->assertSessionHasErrors('directeurs');
        $this->put("/platform/groupes/{$groupe->id}", $data + ['directeurs' => mb_strtoupper($directeur->email)])->assertSessionHasNoErrors();
        $this->get('/platform/groupes')->assertOk();

        $this->actingAs($directeur->fresh())->get('/groupe')->assertOk()->assertDontSee('Nom Secret')->assertInertia(fn (Assert $p) => $p->has('tableau.hopitaux', 2)
            ->where('tableau.recettes.facture', ['CDF' => 9000, 'USD' => 150])->has('tableau.total.Passages aux urgences')
            ->where('menu', fn ($menu) => collect($menu)->contains('route', 'groupe.tableau')));
        // Le reste de l'application reste limité à son hôpital.
        $this->get('/factures')->assertInertia(fn (Assert $p) => $p->where('factures.total', 1));

        $this->actingAs($this->utilisateur('SuperAdmin', null))->delete("/platform/groupes/{$groupe->id}")->assertSessionHasNoErrors();
        $this->assertNull($directeur->fresh()->groupe_id);
    }
}
