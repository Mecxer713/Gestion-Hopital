<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Administration\Tests;

use App\Models\Service;
use App\Support\Listes;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Feature\HospitalTestCase;

/** Chaque hôpital complète les listes de choix sans développement. */
class ListesTest extends HospitalTestCase
{
    private function service(string $type)
    {
        return $this->post('/services', ['nom' => 'Salle neuve', 'type' => $type]);
    }

    public function test_une_option_ajoutee_sert_tout_de_suite_et_reste_dans_l_hopital(): void
    {
        $this->actingAs($this->utilisateur('Admin', $this->hopitalA));
        $this->get('/listes')->assertOk()->assertInertia(fn (Assert $p) => $p->component('Listes/Index')->has('listes', count(app(Listes::class)->catalogue())));
        $this->service('Dialyse')->assertInvalid('type');

        $this->post('/listes/administration.services', ['valeur' => 'Dialyse'])->assertSessionHasNoErrors();
        $this->post('/listes/administration.services', ['valeur' => 'dialyse'])->assertInvalid(['valeur' => 'déjà dans cette liste']);
        $this->service('Dialyse')->assertSessionHasNoErrors();
        $this->assertSame('Dialyse', Service::first()->type);

        // L'hôpital voisin garde ses propres listes.
        $this->actingAs($this->utilisateur('Admin', $this->hopitalB));
        $this->service('Dialyse')->assertInvalid('type');
        $this->delete('/listes/administration.services', ['valeur' => 'Dialyse'])->assertNotFound();
        $this->post('/listes/inconnue', ['valeur' => 'x'])->assertNotFound();
    }

    public function test_masquer_ranger_et_supprimer_gardent_les_fiches(): void
    {
        $this->actingAs($this->utilisateur('Admin', $this->hopitalA));
        $liste = '/listes/administration.services';
        $this->post($liste, ['valeur' => 'Dialyse'])->assertSessionHasNoErrors();
        $this->service('Dialyse')->assertSessionHasNoErrors();
        $service = Service::first();

        $place = fn () => array_search('Dialyse', Listes::toutes('administration.services'), true);
        $avant = $place();
        $this->put($liste, ['valeur' => 'Dialyse', 'sens' => 'monter'])->assertSessionHasNoErrors();
        $this->assertSame($avant - 1, $place());

        $this->put($liste, ['valeur' => 'Dialyse', 'actif' => false])->assertSessionHasNoErrors();
        $this->service('Dialyse')->assertInvalid('type');
        // La fiche qui porte déjà l'option se modifie toujours.
        $this->put("/services/{$service->id}", ['nom' => 'Salle rénovée', 'type' => 'Dialyse'])->assertSessionHasNoErrors();

        $this->delete($liste, ['valeur' => 'Dialyse'])->assertSessionHasNoErrors();
        $this->assertNotContains('Dialyse', Listes::toutes('administration.services'));
        $this->assertSame('Dialyse', $service->fresh()->type);

        // Les options dont le logiciel se sert et les options de départ sont protégées.
        $this->put($liste, ['valeur' => 'Urgences', 'actif' => false])->assertInvalid('valeur');
        $this->delete($liste, ['valeur' => 'Clinique'])->assertNotFound();
    }

    public function test_les_listes_demandent_leur_droit(): void
    {
        foreach (['Médecin', 'Comptable', 'Réceptionniste'] as $role) {
            $this->actingAs($this->utilisateur($role, $this->hopitalA));
            $this->get('/listes')->assertForbidden();
            $this->post('/listes/administration.services', ['valeur' => 'Dialyse'])->assertForbidden();
            $this->delete('/listes/administration.services', ['valeur' => 'Dialyse'])->assertForbidden();
        }
        $this->actingAs($this->utilisateur('Directeur médical', $this->hopitalA));
        $this->post('/listes/administration.services', ['valeur' => 'Dialyse'])->assertSessionHasNoErrors();
        $this->delete('/listes/administration.services', ['valeur' => 'Dialyse'])->assertForbidden();
        $this->get('/listes/export')->assertForbidden();
    }
}
