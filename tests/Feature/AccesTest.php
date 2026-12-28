<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Tests\Feature;

use Modules\Administration\Models\Agent;
use Modules\Facturation\Models\Facture;
use App\Models\License;
use Modules\Patients\Models\Patient;
use App\Models\Proprietaite;
use App\Models\User;
use App\Services\LicenseService;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Fortify\Fortify;
use PragmaRX\Google2FA\Google2FA;

class AccesTest extends HospitalTestCase
{
    public function test_la_2fa_est_exigee_a_la_connexion(): void
    {
        $secret = app(Google2FA::class)->generateSecretKey();
        $user = $this->utilisateur('Médecin', $this->hopitalA);
        $user->forceFill([
            'two_factor_secret' => Fortify::currentEncrypter()->encrypt($secret),
            'two_factor_confirmed_at' => now(),
        ])->save();

        $this->post('/login', ['email' => $user->email, 'password' => 'faux'])->assertSessionHasErrors('email');
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/two-factor-challenge');
        $this->assertGuest();

        $this->post('/two-factor-challenge', ['code' => app(Google2FA::class)->getCurrentOtp($secret)])
            ->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_connexion_et_recherche_ignorent_les_majuscules(): void
    {
        $admin = $this->utilisateur('Admin', $this->hopitalA);
        $admin->update(['email' => 'Dr.Kabila@Hopital.cd']);
        Facture::factory()->create(['proprietaite_id' => $this->hopitalA->id, 'nom_patient' => 'MUKENDI Jean']);

        $this->post('/login', ['email' => 'DR.kabila@hopital.cd', 'password' => 'password']);
        $this->assertAuthenticatedAs($admin);

        $this->get('/factures?search=mukendi')
            ->assertInertia(fn ($page) => $page->has('factures.data', 1));
    }

    public function test_les_secrets_2fa_ne_sont_jamais_serialises(): void
    {
        $user = (new User)->forceFill(['two_factor_secret' => 's', 'two_factor_recovery_codes' => 'r']);

        $this->assertArrayNotHasKey('two_factor_secret', $user->toArray());
        $this->assertArrayNotHasKey('two_factor_recovery_codes', $user->toArray());
    }

    public function test_parametres_et_licence_reserves_aux_administrateurs(): void
    {
        $this->actingAs($this->utilisateur('Infirmier', $this->hopitalA));
        $this->post('/settings/bank', ['iban' => 'PIRATE'])->assertForbidden();
        $this->post('/license/activate', ['license_key' => 'X'])->assertForbidden();

        $this->actingAs($this->utilisateur('Admin', $this->hopitalA));
        $this->post('/settings/bank', ['iban' => 'CD00'])->assertSessionHasNoErrors();
        $this->assertSame('CD00', $this->hopitalA->fresh()->bank_settings['iban']);
    }

    public function test_seul_un_admin_supprime_un_patient(): void
    {
        $patient = Patient::factory()->create(['proprietaite_id' => $this->hopitalA->id]);

        $this->actingAs($this->utilisateur('Comptable', $this->hopitalA));
        $this->delete("/patients/{$patient->id}")->assertForbidden();

        $this->actingAs($this->utilisateur('Admin', $this->hopitalA));
        $this->delete("/patients/{$patient->id}")->assertRedirect('/patients');
        $this->assertSoftDeleted($patient);
    }

    public function test_changement_de_role(): void
    {
        $admin = $this->utilisateur('Admin', $this->hopitalA);
        $infirmier = $this->utilisateur('Infirmier', $this->hopitalA);
        $externe = $this->utilisateur('Infirmier', $this->hopitalB);
        $this->actingAs($admin);

        $this->put("/platform/users/{$infirmier->id}/role", ['role' => 'Médecin'])->assertSessionHasNoErrors();
        $this->assertTrue($infirmier->fresh()->hasRole('Médecin'));

        $this->put("/platform/users/{$infirmier->id}/role", ['role' => 'SuperAdmin'])->assertForbidden();
        $this->put("/platform/users/{$externe->id}/role", ['role' => 'Médecin'])->assertForbidden();
        $this->put("/platform/users/{$admin->id}/role", ['role' => 'Infirmier'])->assertForbidden();
    }

    public function test_creation_puis_depart_d_un_agent(): void
    {
        $this->actingAs($this->utilisateur('Admin', $this->hopitalA));

        $this->post('/agents', [
            'dateCreation' => '2026-01-01', 'noms' => 'Marie Lukusa', 'email' => 'marie@hopital-a.cd', 'telephone' => '099',
            'adresse' => 'Gombe', 'categorie' => 'Réceptionniste', 'qualification' => 'Accueil', 'etatcivil' => 'Célibataire',
            'nombreEnfant' => 0,
        ])->assertSessionHasNoErrors()->assertSessionHas('identifiants');

        $motDePasse = session('identifiants')['mot_de_passe'];
        $user = User::where('email', 'marie@hopital-a.cd')->firstOrFail();
        $this->assertTrue($user->hasRole('Réceptionniste'));
        $this->assertNotSame('password', $motDePasse);
        $this->assertTrue(auth()->validate(['email' => $user->email, 'password' => $motDePasse]));

        $this->delete('/agents/' . Agent::firstOrFail()->id)->assertRedirect('/agents');
        $user->refresh();
        $this->assertFalse(auth()->validate(['email' => $user->email, 'password' => $motDePasse]));
        $this->assertNull($user->proprietaite_id);
        $this->assertCount(0, $user->roles);
    }

    public function test_superadmin_sans_hopital_selectionne(): void
    {
        $this->actingAs($this->utilisateur('SuperAdmin'));

        $this->get('/patients')->assertRedirect('/dashboard');
        $this->post('/platform/hospitals', ['nom_firme' => 'Nouvel Hôpital'])->assertSessionHasNoErrors();
        $hopital = Proprietaite::where('nom_firme', 'Nouvel Hôpital')->firstOrFail();

        $this->post('/platform/tenant/switch', ['hospital_id' => $hopital->id]);
        $this->get('/settings')->assertInertia(fn (Assert $p) => $p->where('settings.general.nom_firme', 'Nouvel Hôpital'));
    }

    public function test_une_licence_expiree_ne_s_active_pas(): void
    {
        $service = app(LicenseService::class);
        $expiree = License::create(['key' => 'VIEILLE', 'status' => 'active', 'expires_at' => now()->subDay()]);
        $valide = $service->generateLicense(10, 1000, now()->addYear());

        $this->assertFalse($service->activateLicense($this->hopitalA, $expiree->key));
        $this->assertTrue($service->activateLicense($this->hopitalA, $valide->key));
        $this->assertFalse($service->activateLicense($this->hopitalB, $valide->key));
        $this->assertTrue($this->hopitalA->fresh()->hasValidLicense());
    }

    public function test_toutes_les_pages_s_affichent_pour_un_admin(): void
    {
        $this->actingAs($this->utilisateur('Admin', $this->hopitalA));
        $facture = Facture::factory()->create(['statut' => 'En attente']);

        foreach (['agents', 'patients', 'fiches', 'consultations', 'ordonnances', 'labo', 'produits', 'commandes', 'receptions', 'fournisseurs', 'chambres', 'hebergements', 'factures', 'rendezvous'] as $module) {
            $this->get("/$module")->assertOk();
            $this->get("/$module/create")->assertOk();
        }

        foreach (['/dashboard', '/license', '/settings', '/platform/users', '/profile', "/factures/{$facture->id}", "/factures/{$facture->id}/checkout"] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_un_identifiant_impossible_donne_page_introuvable(): void
    {
        $this->actingAs($this->utilisateur('Admin', $this->hopitalA));
        $this->get('/patients/abc')->assertNotFound();
        $this->get('/factures/99999999999999999999')->assertNotFound();
    }
}
