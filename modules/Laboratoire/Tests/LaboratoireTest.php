<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Laboratoire\Tests;

use Inertia\Testing\AssertableInertia as Assert;
use Modules\Laboratoire\Models\ExamenLabo;
use Modules\Laboratoire\Models\ModeleExamen;
use Modules\Patients\Models\Patient;
use Tests\Feature\HospitalTestCase;

class LaboratoireTest extends HospitalTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs($this->utilisateur('Admin', $this->hopitalA));
    }

    private function patient(array $plus = []): Patient
    {
        return Patient::create(['nom_pat' => 'Mbuyi Anne', 'age_pat' => 25, 'adresse_pat' => 'x', 'tel_pat' => '0', 'type_pat' => 'Privé', 'proprietaite_id' => $this->hopitalA->id, ...$plus]);
    }

    public function test_examen_de_laboratoire_avec_resultats(): void
    {
        $patient = Patient::factory()->create();
        $donnees = ['patient_id' => $patient->id, 'type_examen' => 'Biochimie', 'statut' => 'En attente'];
        $this->post('/labo', $donnees)->assertSessionHasNoErrors();
        $examen = ExamenLabo::firstOrFail();

        $this->put("/labo/{$examen->id}", [
            ...$donnees, 'statut' => 'Terminé',
            'resultats' => [['parametre' => 'Glycémie', 'valeur' => '0.95', 'unite' => 'g/L', 'valeur_reference' => '0.70-1.10', 'interpretation' => '']],
        ])->assertSessionHasNoErrors();

        $this->get("/labo/{$examen->id}/edit")->assertInertia(fn (Assert $p) => $p
            ->where('examen.statut', 'Terminé')->where('examen.resultats.0.parametre', 'Glycémie'));
        $this->delete("/labo/{$examen->id}")->assertRedirect('/labo');
        $this->assertSoftDeleted($examen);
    }

    public function test_modele_d_examen_et_compte_rendu(): void
    {
        $patient = $this->patient();
        $this->actingAs($this->utilisateur('Médecin', $this->hopitalA));
        $this->post('/modeles-examen', ['nom' => 'Glycémie', 'type_examen' => 'Biochimie', 'parametres' => [['parametre' => 'Glucose', 'unite' => 'g/L', 'valeur_min' => 0.7, 'valeur_max' => 1.1]]])->assertSessionHasNoErrors();
        $modele = ModeleExamen::first();
        $examen = ['patient_id' => $patient->id, 'modele_examen_id' => $modele->id, 'type_examen' => 'Biochimie', 'statut' => 'En attente'];
        $this->post('/labo', $examen)->assertSessionHasNoErrors();
        $id = ExamenLabo::value('id');
        $this->put("/labo/{$id}", $examen)->assertForbidden();
        $medecin = auth()->user();
        $this->actingAs($this->utilisateur('Technicien de laboratoire', $this->hopitalA));
        $this->post("/labo/{$id}/valider")->assertSessionHasErrors('resultats');

        $this->get("/labo/{$id}/edit")->assertInertia(fn (Assert $p) => $p->where('parametres.0.parametre', 'Glucose'));
        $this->get("/labo/{$id}/pdf")->assertSessionHas('error');
        $this->put("/labo/{$id}", [...$examen, 'statut' => 'Terminé', 'resultats' => [['parametre' => 'Glucose', 'valeur' => '']]])->assertSessionHasErrors('resultats');
        $this->put("/labo/{$id}", [...$examen, 'statut' => 'Terminé', 'resultats' => [
            ['parametre' => 'Glucose', 'valeur' => '1,4', 'valeur_min' => 0.7, 'valeur_max' => 1.1],
            ['parametre' => 'Aspect', 'valeur' => 'Clair'],
        ]])->assertSessionHasNoErrors();
        $this->assertSame([true, false], ExamenLabo::first()->resultats->pluck('anormal')->all());
        // Tant que rien n'est validé, le médecin ne voit pas les valeurs.
        $dossier = fn () => $this->actingAs($medecin)->get("/patients/{$patient->id}")->assertOk();
        $technicien = auth()->user();
        $dossier()->assertDontSee('1,4');
        $this->actingAs($technicien)->post("/labo/{$id}/valider")->assertSessionHasNoErrors();
        $this->put("/labo/{$id}", [...$examen, 'resultats' => [['parametre' => 'Glucose', 'valeur' => '9']]])->assertSessionHasErrors('validation');
        $dossier()->assertSee('1,4');
        $this->assertSame('Résultats disponibles', $medecin->unreadNotifications()->first()->data['titre']);
        $this->get("/labo/{$id}/pdf")->assertOk()->assertHeader('content-type', 'application/pdf');
    }
}
