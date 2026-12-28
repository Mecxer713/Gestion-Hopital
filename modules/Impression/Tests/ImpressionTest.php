<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Impression\Tests;

use Inertia\Testing\AssertableInertia as Assert;
use Modules\Impression\Models\Affectation;
use Modules\Impression\Models\Impression;
use Modules\Impression\Models\Imprimante;
use Modules\Impression\Models\ModeleEtiquette;
use Modules\Impression\Models\Poste;
use Modules\Impression\Services\Code128;
use Modules\Impression\Services\EtiquetteService;
use Modules\Impression\Services\Reseau;
use Modules\Patients\Models\Patient;
use Tests\Feature\HospitalTestCase;

class ImpressionTest extends HospitalTestCase
{
    public function test_chaque_hopital_dessine_ses_etiquettes(): void
    {
        $patient = Patient::factory()->create(['proprietaite_id' => $this->hopitalA->id, 'nom_pat' => 'Aline <b>Mbuyi</b>']);
        $accueil = $this->utilisateur('Réceptionniste', $this->hopitalA);
        $page = "/imprimer/etiquettes/patient/{$patient->id}";
        $this->actingAs($accueil)->get($page)->assertOk()->assertSee('Aline &lt;b&gt;Mbuyi', false)->assertSee($patient->num_dossier);
        $this->post('/etiquettes', ['type' => 'patient'])->assertForbidden();

        $this->actingAs($this->utilisateur('Admin', $this->hopitalA));
        $this->post('/etiquettes', ['type' => 'patient'])->assertRedirect();
        $modele = ModeleEtiquette::sole();
        $element = ['type' => 'texte', 'texte' => 'CLINIQUE A {num_dossier}', 'x' => 1, 'y' => 1, 'largeur' => 40, 'hauteur' => 5, 'taille' => 8, 'aligne' => 'gauche'];
        $envoi = ['nom' => 'Petite', 'largeur' => 45, 'hauteur' => 20, 'copies' => 2, 'defaut' => true, 'elements' => [$element]];
        $this->put("/etiquettes/{$modele->id}", [...$envoi, 'elements' => [[...$element, 'x' => 'position:fixed']]])->assertSessionHasErrors('elements.0.x');
        $this->put("/etiquettes/{$modele->id}", $envoi)->assertSessionHasNoErrors();
        $this->get("/etiquettes/{$modele->id}/essai")->assertOk()->assertSee('CLINIQUE A');
        $rendu = $this->actingAs($accueil)->get($page)->assertOk()->getContent();
        $this->assertSame(2, substr_count($rendu, "CLINIQUE A {$patient->num_dossier}"));

        // L'autre hôpital garde son propre dessin et ne voit pas ce patient.
        $this->actingAs($this->utilisateur('Réceptionniste', $this->hopitalB))->get($page)->assertNotFound();
        $autre = Patient::factory()->create(['proprietaite_id' => $this->hopitalB->id]);
        $this->get("/imprimer/etiquettes/patient/{$autre->id}")->assertOk()->assertDontSee('CLINIQUE A');
        $this->actingAs($this->utilisateur('Comptable', $this->hopitalA))->get('/imprimer/etiquettes/echantillon/1')->assertForbidden();
    }

    public function test_l_imprimante_suit_le_poste_puis_le_module(): void
    {
        $this->actingAs($this->utilisateur('Admin', $this->hopitalA));
        $ajouter = fn (string $nom, array $plus = []) => $this->post('/imprimantes', ['nom' => $nom, 'mode' => 'navigateur', 'port' => 9100, 'resolution' => 203, 'actif' => true, ...$plus]);
        foreach (['Bureau', 'Labo', 'Accueil'] as $nom) {
            $ajouter($nom)->assertSessionHasNoErrors();
        }
        foreach (['8.8.8.8', '127.0.0.1', '169.254.169.254', 'hopital.cd', ''] as $adresse) {
            $ajouter('X', ['mode' => 'zpl', 'adresse' => $adresse])->assertSessionHasErrors('adresse');
        }
        $this->post('/postes', ['nom' => 'Accueil 1'])->assertSessionHasNoErrors();
        $poste = Poste::sole();
        $id = Imprimante::pluck('id', 'nom');
        $this->put('/imprimantes/affectations', ['affectations' => [
            ['imprimante_id' => $id['Bureau']], ['imprimante_id' => $id['Labo'], 'module' => 'Laboratoire'], ['imprimante_id' => $id['Accueil'], 'poste_id' => $poste->id, 'objet' => 'etiquette:patient'],
        ]])->assertSessionHasNoErrors();
        $choix = fn (string $module, string $objet, ?Poste $p) => Affectation::pour($module, $objet, $p)?->nom;
        $this->assertSame('Bureau', $choix('Patients', 'etiquette:patient', null));
        $this->assertSame('Labo', $choix('Laboratoire', 'etiquette:echantillon', $poste));
        $this->assertSame('Accueil', $choix('Patients', 'etiquette:patient', $poste));

        // Le poste est mémorisé dans le navigateur, et chaque impression laisse une trace.
        $this->post('/mon-poste', ['poste_id' => $poste->id])->assertCookie('poste', (string) $poste->id);
        $patient = Patient::factory()->create(['proprietaite_id' => $this->hopitalA->id]);
        $this->withCookie('poste', (string) $poste->id)->get("/imprimer/etiquettes/patient/{$patient->id}")->assertOk()->assertSee('Accueil');
        $this->assertSame([$poste->id, $id['Accueil']], [Impression::sole()->poste_id, Impression::sole()->imprimante_id]);
        $this->get('/imprimantes')->assertInertia(fn (Assert $p) => $p->has('journal', 1)->has('objets'));
        $this->get('/mon-poste')->assertInertia(fn (Assert $p) => $p->where('actuel', $poste->id));
    }

    public function test_envoi_direct_seulement_si_le_serveur_est_dans_l_hopital(): void
    {
        $imprimante = Imprimante::create(['proprietaite_id' => $this->hopitalA->id, 'nom' => 'Zebra', 'mode' => 'zpl', 'adresse' => '192.168.1.9', 'port' => 9100, 'resolution' => 203, 'actif' => true]);
        Affectation::create(['proprietaite_id' => $this->hopitalA->id, 'imprimante_id' => $imprimante->id]);
        $patient = Patient::factory()->create(['proprietaite_id' => $this->hopitalA->id, 'nom_pat' => "Jean^XZ~JA\n"]);
        $envoi = "/imprimer/etiquettes/patient/{$patient->id}";
        $this->actingAs($this->utilisateur('Réceptionniste', $this->hopitalA))->post($envoi)->assertSessionHasErrors('imprimante');

        config(['impression.reseau' => true]);
        $recu = '';
        $this->mock(Reseau::class)->shouldReceive('envoyer')->once()->andReturnUsing(function ($i, $contenu) use (&$recu) {
            $recu = $contenu;
        });
        $this->post($envoi, ['copies' => 3])->assertSessionHasNoErrors();
        $this->assertStringStartsWith('^XA', $recu);
        $this->assertStringContainsString('^PQ3', $recu);
        $this->assertStringContainsString('Jean_5EXZ_7EJA', $recu); // un nom ne commande pas l'imprimante
        $this->assertSame(1, substr_count($recu, '^XZ'));
        $this->assertSame('Envoyée', Impression::sole()->statut);
    }

    public function test_toutes_les_etiquettes_fournies_tiennent_dans_leur_format(): void
    {
        $this->actingAs($this->utilisateur('Admin', $this->hopitalA));
        $service = app(EtiquetteService::class);
        $this->assertNotEmpty($service->types());
        foreach ($service->types() as $cle => $type) {
            foreach ($type['elements'] as $e) {
                $this->assertLessThanOrEqual($type['largeur'], $e['x'] + $e['largeur'], $cle);
                $this->assertLessThanOrEqual($type['hauteur'], $e['y'] + $e['hauteur'], $cle);
                preg_match_all('/\{(\w+)\}/', $e['texte'], $champs);
                $this->assertSame([], array_diff($champs[1], array_keys($type['champs'])), $cle);
            }
            $this->assertSame([], array_diff(array_keys($type['champs']), array_keys($type['exemple'])), $cle);
            $this->assertNotEmpty($service->composer($service->standard($cle), $type['exemple']));
        }
        $this->assertSame(11 * 3 + 13, array_sum(Code128::largeurs('A'))); // début, lettre, contrôle, fin
    }
}
