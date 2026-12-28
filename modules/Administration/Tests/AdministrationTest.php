<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Administration\Tests;

use App\Droits\Droits;
use App\Models\License;
use App\Models\Service;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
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

    public function test_un_hopital_regle_ses_roles_sans_toucher_a_l_autre(): void
    {
        $role = Role::findByName('Réceptionniste');
        $accueilA = $this->utilisateur('Réceptionniste', $this->hopitalA);
        $accueilB = $this->utilisateur('Réceptionniste', $this->hopitalB);
        $this->actingAs($accueilA)->get('/caisse')->assertForbidden();
        $this->get('/roles')->assertForbidden();

        $this->actingAs($this->utilisateur('Admin', $this->hopitalA));
        $this->get('/roles')->assertOk();
        $this->get("/roles/{$role->id}")->assertOk();
        $codes = app(Droits::class)->duRole($role, $this->hopitalA->id);
        // Un droit de la plateforme ne se donne pas, même en l'envoyant à la main.
        $this->put("/roles/{$role->id}", ['codes' => [...$codes, 'CAISSE:READ', 'HOPITAUX:READ']])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('activity_log', ['description' => 'Droits du rôle modifiés : Réceptionniste']);

        $this->actingAs($accueilA)->get('/caisse')->assertOk();
        $this->get('/platform/hospitals')->assertForbidden();
        $this->actingAs($accueilB)->get('/caisse')->assertForbidden();

        $this->actingAs($this->utilisateur('Admin', $this->hopitalA))->post("/roles/{$role->id}/depart")->assertSessionHasNoErrors();
        $this->actingAs($accueilA)->get('/caisse')->assertForbidden();
    }

    public function test_role_cree_par_l_hopital_droits_personnels_et_services(): void
    {
        $admin = $this->utilisateur('Admin', $this->hopitalA);
        $this->actingAs($admin)->post('/roles', ['libelle' => 'Major de pédiatrie', 'modele_id' => Role::findByName('Infirmier')->id])->assertSessionHasNoErrors();
        $this->post('/roles', ['libelle' => 'infirmier'])->assertSessionHasErrors('libelle');
        $major = Role::where('libelle', 'Major de pédiatrie')->sole();
        $this->post('/services', ['nom' => 'Pédiatrie', 'type' => 'Clinique', 'personnel' => []])->assertSessionHasNoErrors();

        $agent = $this->utilisateur('Infirmier', $this->hopitalA);
        $this->put("/platform/users/{$agent->id}/role", ['roles' => [$major->name, 'Réceptionniste'], 'services' => [Service::value('id')]])->assertSessionHasNoErrors();
        $this->assertSame(1, $agent->services()->count());
        $this->actingAs($agent->fresh())->get('/patients/create')->assertOk(); // vient du rôle Réceptionniste

        $this->actingAs($admin)->put("/platform/users/{$agent->id}/droits", ['codes' => ['CAISSE:READ']])->assertSessionHasNoErrors();
        $this->actingAs($agent->fresh())->get('/caisse')->assertOk();
        $this->get('/patients')->assertForbidden();
        $this->actingAs($admin)->delete("/roles/{$major->id}")->assertSessionHas('error');

        // Le rôle d'un hôpital n'existe pas pour l'autre.
        $this->actingAs($this->utilisateur('Admin', $this->hopitalB))->get("/roles/{$major->id}")->assertNotFound();
        $this->put('/platform/users/'.$this->utilisateur('Infirmier', $this->hopitalB)->id.'/role', ['roles' => [$major->name]])->assertForbidden();
        $this->put("/platform/users/{$agent->id}/droits", ['codes' => []])->assertForbidden();
    }

    public function test_personne_ne_donne_plus_que_ce_qu_il_a(): void
    {
        $chef = $this->utilisateur('Responsable RH', $this->hopitalA);
        DB::table('droits_accordes')->insert(array_map(fn ($d) => ['proprietaite_id' => $this->hopitalA->id, 'user_id' => $chef->id, 'droit' => $d, 'accorde' => true],
            ['UTILISATEURS:READ', 'UTILISATEURS:UPDATE', 'ROLES:READ', 'ROLES:UPDATE']));
        $agent = $this->utilisateur('Infirmier', $this->hopitalA);
        $this->actingAs($chef)->put("/platform/users/{$agent->id}/role", ['roles' => ['Admin']])->assertForbidden();
        $this->put("/platform/users/{$agent->id}/role", ['roles' => ['Infirmier', 'Comptable']])->assertForbidden();
        $this->put("/platform/users/{$chef->id}/droits", ['codes' => ['FACTURES:READ']])->assertForbidden();
        $this->put('/platform/users/'.$this->utilisateur('Admin', $this->hopitalA)->id.'/droits', ['codes' => []])->assertForbidden();

        $avant = app(Droits::class)->pour($agent);
        $this->put("/platform/users/{$agent->id}/droits", ['codes' => ['FACTURES:DELETE', 'AGENTS:READ']])->assertSessionHasNoErrors();
        $apres = app(Droits::class)->pour($agent->fresh());
        $this->assertContains('AGENTS:READ', $apres);
        $this->assertNotContains('FACTURES:DELETE', $apres);
        $this->assertContains('DMI:READ', $avant);
        $this->assertContains('DMI:READ', $apres); // il ne l'a pas : il ne peut pas non plus le retirer
    }
}
