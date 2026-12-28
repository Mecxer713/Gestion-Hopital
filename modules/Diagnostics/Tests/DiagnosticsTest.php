<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Diagnostics\Tests;

use Illuminate\Http\UploadedFile;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\Diagnostics\Models\CodeDiagnostic;
use Modules\Diagnostics\Models\Diagnostic;
use Modules\Patients\Models\Patient;
use Tests\Feature\HospitalTestCase;

class DiagnosticsTest extends HospitalTestCase
{
    public function test_catalogue_diagnostic_et_rapport(): void
    {
        $admin = $this->utilisateur('Admin', $this->hopitalA);
        $this->actingAs($admin)->post('/catalogue-diagnostics/depart')->assertSessionHas('success', '47 codes chargés.');
        $csv = fn (string $texte) => $this->post('/catalogue-diagnostics/import', ['fichier' => UploadedFile::fake()->createWithContent('codes.csv', $texte)]);
        $csv("code;libelle\nB54;Paludisme\nxx;Faux")->assertSessionHasErrors('fichier');
        $csv(mb_convert_encoding("Code;Libellé\nA00;Choléra confirmé\nZ99;Dépendance", 'Windows-1252', 'UTF-8'))->assertSessionHas('success', '2 codes chargés.');
        $cholera = CodeDiagnostic::where('code', 'A00')->sole();
        $this->assertSame('Choléra confirmé', $cholera->libelle);
        $this->assertTrue($cholera->a_declarer); // la colonne absente ne change rien
        $this->get('/catalogue-diagnostics?search=palu')->assertInertia(fn (Assert $p) => $p->has('codes.data', 2));

        $enfant = Patient::factory()->create(['proprietaite_id' => $this->hopitalA->id, 'date_naissance' => now()->subYears(3)->toDateString(), 'sexe' => 'F']);
        $medecin = $this->utilisateur('Médecin', $this->hopitalA);
        $this->actingAs($medecin)->getJson('/diagnostics/codes?q=CHOL')->assertJsonPath('0.code', 'A00');
        $data = ['patient_id' => $enfant->id, 'code_diagnostic_id' => $cholera->id, 'date' => today()->toDateString(), 'type' => 'Principal', 'certitude' => 'Suspecté'];
        $this->post('/diagnostics', $data)->assertRedirect("/patients/{$enfant->id}")->assertSessionHas('warning');
        $this->patch('/diagnostics/' . Diagnostic::sole()->id . '/confirmer')->assertSessionHas('success');
        $this->get('/diagnostics?search=chol')->assertInertia(fn (Assert $p) => $p->has('diagnostics.data', 1));

        $this->get('/diagnostics/rapport')->assertInertia(fn (Assert $p) => $p->where('rapport.maladies.0.cas.Moins de 5 ans.F', 1)
            ->where('rapport.maladies.0.confirmes', 1)->has('rapport.indicateurs.Hospitalisation')->has('rapport.indicateurs.Urgences')->has('rapport.indicateurs.Maternité'));
        $this->get('/diagnostics/rapport/export')->assertOk()->assertDownload();

        $this->actingAs($this->utilisateur('Infirmier', $this->hopitalA))->post('/diagnostics', $data)->assertForbidden();
        $this->actingAs($this->utilisateur('Médecin', $this->hopitalB))->post('/diagnostics', $data)->assertSessionHasErrors(['patient_id', 'code_diagnostic_id']);
    }
}
