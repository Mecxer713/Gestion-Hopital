<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Administration\Tests;

use App\Models\License;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Feature\HospitalTestCase;

class AdministrationTest extends HospitalTestCase
{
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
}
