<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Imagerie\Tests;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\Imagerie\Models\DemandeImagerie;
use Modules\Patients\Models\Patient;
use Tests\Feature\HospitalTestCase;

class ImagerieTest extends HospitalTestCase
{
    public function test_de_la_demande_au_compte_rendu(): void
    {
        Storage::fake('local');
        $patient = Patient::factory()->create(['proprietaite_id' => $this->hopitalA->id]);
        $medecin = $this->utilisateur('Médecin', $this->hopitalA);
        $this->actingAs($medecin)->post('/imagerie', [
            'patient_id' => $patient->id, 'modalite' => 'Radiographie', 'region' => 'Thorax', 'indication' => 'Toux', 'prescripteur' => 'Dr A', 'urgent' => true,
        ])->assertSessionHasNoErrors();
        $demande = DemandeImagerie::first();
        $this->get("/imagerie/{$demande->id}/pdf")->assertSessionHas('error');

        $radiologue = $this->utilisateur('Radiologue', $this->hopitalA);
        $this->actingAs($radiologue);
        $envoyer = fn (UploadedFile ...$f) => $this->post("/imagerie/{$demande->id}/images", ['fichiers' => $f]);
        // L'extension ne suffit pas : le contenu est vérifié, et rien n'est gardé.
        $envoyer(UploadedFile::fake()->image('a.png'), UploadedFile::fake()->createWithContent('b.dcm', '<?php echo 1;'))->assertSessionHasErrors('fichiers');
        $this->assertSame([], Storage::disk('local')->allFiles());
        $envoyer(UploadedFile::fake()->image('a.png'), UploadedFile::fake()->createWithContent('b.dcm', str_repeat("\0", 128) . 'DICM...'))->assertSessionHasNoErrors();
        $this->assertSame(['image', 'dicom'], $demande->images->pluck('type')->all());
        $this->assertSame('Réalisé', $demande->fresh()->statut);

        $image = "/imagerie/{$demande->id}/images/{$demande->images[0]->id}";
        $this->get($image)->assertOk()->assertHeader('x-content-type-options', 'nosniff');
        $this->get("/imagerie/{$demande->id}")->assertOk();

        $rapport = ['compte_rendu' => 'Poumons clairs.', 'conclusion' => 'Normal.'];
        $this->actingAs($this->utilisateur('Infirmier', $this->hopitalA))->put("/imagerie/{$demande->id}/interpretation", $rapport)->assertForbidden();
        $this->actingAs($medecin)->put("/imagerie/{$demande->id}/interpretation", $rapport)->assertForbidden();
        $this->actingAs($radiologue)->put("/imagerie/{$demande->id}/interpretation", $rapport)->assertSessionHasNoErrors();
        $this->delete($image)->assertSessionHasErrors('fichiers');
        $this->get("/imagerie/{$demande->id}/pdf")->assertOk()->assertHeader('content-type', 'application/pdf');
        // Signé : le compte rendu ne change plus, une correction passe par un avenant, le prescripteur est prévenu.
        $this->put("/imagerie/{$demande->id}/interpretation", $rapport)->assertSessionHasErrors('validation');
        $this->post("/imagerie/{$demande->id}/avenants", ['motif' => 'Relecture', 'texte' => 'Nodule de 3 mm.'])->assertSessionHasNoErrors();
        $this->assertSame(2, $medecin->unreadNotifications()->count());
        $this->actingAs($medecin)->get("/patients/{$patient->id}")->assertOk()->assertSee('Normal.');

        $this->actingAs($this->utilisateur('Réceptionniste', $this->hopitalA))->get($image)->assertForbidden();
        $this->actingAs($this->utilisateur('Médecin', $this->hopitalB))->get($image)->assertNotFound();
    }
}
