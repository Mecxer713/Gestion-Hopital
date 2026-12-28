<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Formulaires\Tests;

use App\Support\ChampsLibres;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\Formulaires\Models\FichePatient;
use Modules\Formulaires\Models\Formulaire;
use Modules\Formulaires\Services\ModelesStandard;
use Modules\Patients\Models\Patient;
use Tests\Feature\HospitalTestCase;

class FormulairesTest extends HospitalTestCase
{
    public function test_chaque_hopital_adapte_ses_fiches(): void
    {
        $this->actingAs($this->utilisateur('Admin', $this->hopitalA))->get('/formulaires')->assertOk();
        $this->actingAs($this->utilisateur('Admin', $this->hopitalB))->get('/formulaires')->assertOk();
        $nombre = count(app(ModelesStandard::class)->tous());
        $this->assertSame([$nombre, $nombre], [Formulaire::withoutGlobalScopes()->where('proprietaite_id', $this->hopitalA->id)->count(), Formulaire::count()]);

        $this->actingAs($this->utilisateur('Directeur médical', $this->hopitalA));
        $sortie = Formulaire::where('cle', 'sortie')->sole();
        $avant = $sortie->champs[0]['cle'];
        $champs = [['cle' => $avant, 'libelle' => 'Arrivée', 'type' => 'date', 'requis' => true], ['libelle' => 'Arrivée', 'type' => 'choix', 'options' => []]];
        $envoi = ['titre' => 'Sortie', 'clinique' => true, 'actif' => true, 'champs' => $champs];
        $this->put("/formulaires/{$sortie->id}", $envoi)->assertSessionHasErrors('champs.1.options');
        $envoi['champs'][1]['options'] = ['A', 'B'];
        $this->put("/formulaires/{$sortie->id}", $envoi)->assertSessionHasNoErrors();
        $this->assertSame([$avant, 'arrivee'], array_column($sortie->fresh()->champs, 'cle')); // renommer garde la clé
        $this->get('/formulaires')->assertInertia(fn (Assert $p) => $p->where('formulaires', fn ($l) => collect($l)->firstWhere('cle', 'sortie')['origine'] === 'Standard adaptée'));
        $this->post("/formulaires/{$sortie->id}/standard")->assertSessionHasNoErrors();
        $this->assertSame($avant, $sortie->fresh()->champs[0]['cle']);
        $this->delete("/formulaires/{$sortie->id}")->assertSessionHas('error');
        $this->actingAs($this->utilisateur('Admin', $this->hopitalB))->get("/formulaires/{$sortie->id}/edit")->assertNotFound();
    }

    public function test_remplir_valider_et_proteger_une_fiche(): void
    {
        app(ModelesStandard::class)->installer($this->hopitalA->id);
        $patient = Patient::factory()->create(['proprietaite_id' => $this->hopitalA->id]);
        $this->actingAs($this->utilisateur('Médecin', $this->hopitalA));
        $modele = Formulaire::where('cle', 'evaluation_infirmiere')->sole();
        $consentement = Formulaire::where('cle', 'consentement')->sole();
        $this->post("/patients/{$patient->id}/fiches/{$modele->id}", ['valeurs' => ['manger' => 'Autre']])->assertSessionHasErrors('valeurs.manger');
        $this->post("/patients/{$patient->id}/fiches/{$consentement->id}", ['valeurs' => ['decision' => 'Accepte', 'pirate' => 'x']])->assertSessionHasNoErrors();
        $fiche = FichePatient::sole();
        $this->assertSame(['decision' => 'Accepte'], $fiche->valeurs);
        $this->post("/fiches-patient/{$fiche->id}/valider")->assertSessionHasErrors('valeurs.acte_propose');
        $complet = collect(ChampsLibres::regles($consentement->champs)[0])->filter(fn ($r) => is_array($r) && $r[0] === 'required')->keys()->mapWithKeys(fn ($c) => [substr($c, 8) => 'Texte'])->all();
        $this->put("/fiches-patient/{$fiche->id}", ['valeurs' => [...$complet, 'decision' => 'Accepte', 'document_papier_signe_et_classe' => true]])->assertSessionHasNoErrors();
        $this->post("/fiches-patient/{$fiche->id}/valider")->assertSessionHasNoErrors();
        $this->put("/fiches-patient/{$fiche->id}", ['valeurs' => ['decision' => 'Refuse']])->assertSessionHasErrors('validation');
        $this->delete("/fiches-patient/{$fiche->id}")->assertSessionHasErrors('validation');
        $this->get("/fiches-patient/{$fiche->id}/pdf")->assertOk();
        $this->get("/patients/{$patient->id}")->assertOk()->assertSee('Consentement');

        // L'accueil remplit la fiche d'admission, sans voir les fiches médicales.
        $this->actingAs($this->utilisateur('Réceptionniste', $this->hopitalA));
        $this->get("/fiches-patient/{$fiche->id}")->assertForbidden();
        $this->get("/patients/{$patient->id}/fiches")->assertInertia(fn (Assert $p) => $p->has('formulaires', 1));
        $this->get("/patients/{$patient->id}/fiches/{$consentement->id}")->assertNotFound();
    }

    public function test_les_champs_ajoutes_apparaissent_dans_le_dossier(): void
    {
        app(ModelesStandard::class)->installer($this->hopitalA->id);
        $this->actingAs($this->utilisateur('Réceptionniste', $this->hopitalA));
        $this->get('/patients/create')->assertInertia(fn (Assert $p) => $p->where('champs.0.cle', 'profession'));
        $patient = ['nom_pat' => 'Aline', 'age_pat' => 30, 'adresse_pat' => 'x', 'tel_pat' => '1', 'type_pat' => 'Privé'];
        $this->post('/patients', [...$patient, 'complement' => ['etat_civil' => 'Autre']])->assertSessionHasErrors('complement.etat_civil');
        $this->post('/patients', [...$patient, 'complement' => ['profession' => 'Enseignante', 'inconnu' => 'x']])->assertSessionHasNoErrors();
        $this->assertSame(['profession' => 'Enseignante'], Patient::sole()->complement);
        $this->get('/patients/'.Patient::sole()->id)->assertInertia(fn (Assert $p) => $p->where('complement.0.texte', 'Enseignante'));
    }
}
