<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Rapports\Tests;

use App\Support\Periode;
use App\Support\Tenant;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\Diagnostics\Models\CodeDiagnostic;
use Modules\Diagnostics\Models\Diagnostic;
use Modules\Hospitalisation\Models\Chambre;
use Modules\Hospitalisation\Models\Hebergement;
use Modules\Laboratoire\Models\ExamenLabo;
use Modules\Patients\Models\Patient;
use Modules\Soins\Models\Consultation;
use Modules\Urgences\Models\Passage;
use Tests\Feature\HospitalTestCase;

class RapportsMedicauxTest extends HospitalTestCase
{
    private Patient $enfant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-04-20 12:00');
        $this->enfant = Tenant::pour($this->hopitalA->id, fn () => Patient::factory()->create(['nom_pat' => 'SECRET Marie', 'sexe' => 'F', 'date_naissance' => '2023-04-21']));
    }

    public function test_les_chiffres_sont_justes_et_ne_melangent_pas_les_hopitaux(): void
    {
        foreach ([$this->hopitalA, $this->hopitalB] as $hopital) {
            Tenant::pour($hopital->id, function () use ($hopital) {
                $patient = $hopital->is($this->hopitalA) ? $this->enfant : Patient::factory()->create();
                $n = 0;
                $passage = function (string $jour, ?int $niveau, ?int $attente, array $suite = []) use ($patient, &$n) {
                    Passage::create(['file' => 'Urgences', 'jour' => $jour, 'numero' => 'U' . ++$n, 'motif' => 'x', 'patient_id' => $patient->id, 'niveau' => $niveau,
                        'arrive_le' => "{$jour} 08:00", 'pris_en_charge_le' => $attente === null ? null : Carbon::parse("{$jour} 08:00")->addMinutes($attente), ...$suite]);
                };
                $passage('2026-04-01', 1, 10, ['statut' => Passage::TERMINE, 'orientation' => 'Hospitalisation']);
                $passage('2026-04-20', 4, 50, ['statut' => Passage::TERMINE, 'orientation' => Passage::DECES]);
                $passage('2026-04-20', null, null);
                $passage('2026-03-31', 3, 20); // période précédente
                Chambre::factory()->create(['numero' => 1, 'capacite' => 2]);
                $sejour = fn (string $du, ?string $au, ?string $issue = null) => Hebergement::create(['dateCreation' => $du, 'dateSortie' => $au, 'issue' => $issue, 'patient_id' => $patient->id, 'numF' => 'F', 'nomComplet' => 'A', 'numero' => '1', 'localisation' => 'A', 'motif' => 'x']);
                $sejour('2026-04-01', '2026-04-11', 'Décédé');
                $sejour('2026-03-30', '2026-04-01', 'Transféré');
            });
        }
        $this->actingAs($this->utilisateur('Directeur médical', $this->hopitalA));

        $urgences = $this->rapport('urgences');
        $this->assertSame(['Passages' => 3, 'Attente moyenne avant les soins' => 30, 'Cas graves (niveaux 1 et 2)' => 33.3, 'Hospitalisés' => 1, 'Partis sans soins' => 0, 'Décès' => 1], $this->valeurs($urgences));
        $this->assertSame(1, $urgences['chiffres'][0]['avant']);
        // Une barre par jour, du 1er au 20 ; un patient non trié a sa propre couleur.
        $gravite = $urgences['graphiques'][0];
        $this->assertCount(20, $gravite['etiquettes']);
        $this->assertSame(['1. Vital', 1], [$gravite['series'][0]['nom'], $gravite['series'][0]['valeurs'][0]]);
        $this->assertSame(['Non trié', 1], [$gravite['series'][5]['nom'], $gravite['series'][5]['valeurs'][19]]);
        // La veille de ses trois ans : 1 à 4 ans.
        $this->assertSame([0, 3, 0, 0, 0, 0, 0], $urgences['graphiques'][4]['series'][0]['valeurs']);

        // 10 nuits sur 2 lits et 20 nuits ; séjours de 10 et 2 nuits.
        $this->assertSame(['Admissions' => 1, 'Sorties' => 2, 'Durée moyenne de séjour' => 6, 'Lits occupés' => 25, 'Décès' => 1, 'Mortalité' => 50], $this->valeurs($this->rapport('hospitalisation')));
    }

    public function test_les_maladies_a_declarer_et_la_periode_choisie(): void
    {
        Tenant::pour($this->hopitalA->id, function () {
            $codes = array_map(fn ($c) => CodeDiagnostic::create(['code' => $c[0], 'libelle' => $c[1], 'a_declarer' => $c[2]])->id, [['A00', 'Choléra', true], ['J00', 'Rhume', false]]);
            foreach ([[0, '2026-01-05', 'Confirmé'], [1, '2026-02-10', 'Suspecté'], [1, '2026-04-01', 'Suspecté']] as [$i, $date, $certitude]) {
                Diagnostic::create(['patient_id' => $this->enfant->id, 'code_diagnostic_id' => $codes[$i], 'date' => $date, 'type' => 'Principal', 'certitude' => $certitude]);
            }
        });
        $this->actingAs($this->utilisateur('Médecin', $this->hopitalA));

        $r = $this->rapport('morbidite', 'periode=libre&du=2026-01-01&au=2026-02-28');
        $this->assertSame(['Diagnostics posés' => 2, 'Patients concernés' => 1, 'Maladies différentes' => 2, 'Diagnostics confirmés' => 50, 'Cas à déclarer' => 1], $this->valeurs($r));
        $this->assertSame('Choléra', $r['graphiques'][2]['series'][0]['nom']);
        $this->assertSame(['code' => 'A00', 'libelle' => 'Choléra', 'declarer' => 'Oui', 'patients' => 1, 'confirmes' => 1, 'cas' => 1], $r['tableaux'][0]['lignes'][0]);

        $this->get('/rapports/medicaux?periode=libre&du=2026-04-10&au=2026-04-01')->assertSessionHasErrors('au');
        $this->get('/rapports/medicaux?periode=libre')->assertSessionHasErrors('du');
    }

    public function test_chacun_ne_voit_que_les_rapports_de_ses_modules(): void
    {
        $attendus = [
            'Technicien de laboratoire' => ['laboratoire', 'equipements'],
            'Radiologue' => ['imagerie', 'equipements'],
            'Pharmacien' => ['delivrances', 'stock', 'equipements'],
            'Responsable RH' => ['personnel', 'equipements'],
        ];
        foreach ($attendus as $role => $cles) {
            $this->actingAs($this->utilisateur($role, $this->hopitalA));
            $this->assertEqualsCanonicalizing($cles, $this->cles(), $role);
        }
        $this->get('/rapports/medicaux/laboratoire')->assertNotFound();
        $this->get('/rapports/medicaux/recettes')->assertNotFound();
        $this->get('/rapports/medicaux/tous')->assertNotFound();

        $this->actingAs($this->utilisateur('Directeur médical', $this->hopitalA));
        $this->assertCount(17, $this->cles());

        foreach (['Comptable', 'Réceptionniste', 'Infirmier'] as $role) {
            $this->actingAs($this->utilisateur($role, $this->hopitalA));
            $this->get('/rapports/medicaux')->assertForbidden();
            $this->get('/rapports/medicaux/tous/excel')->assertForbidden();
        }
        $this->actingAs($this->utilisateur('SuperAdmin'))->withSession(['selected_hospital_id' => $this->hopitalA->id]);
        $this->get('/rapports/medicaux')->assertForbidden();
    }

    public function test_l_activite_des_soignants_demande_un_droit_a_part(): void
    {
        $medecin = $this->utilisateur('Médecin', $this->hopitalA);
        Tenant::pour($this->hopitalA->id, fn () => Consultation::factory()->create(['dateCreation' => '2026-04-02', 'numP' => $this->enfant->id, 'prescripteur_id' => $medecin->id]));

        $titres = fn () => array_column($this->rapport('consultations')['graphiques'], 'titre');
        $this->actingAs($medecin);
        $this->assertNotContains('Consultations par médecin', $titres());
        $this->actingAs($this->utilisateur('Directeur médical', $this->hopitalA));
        $this->assertContains('Consultations par médecin', $titres());
    }

    public function test_les_exports_ne_contiennent_aucun_nom_de_patient(): void
    {
        Tenant::pour($this->hopitalA->id, fn () => ExamenLabo::create(['num_examen' => 'L1', 'patient_id' => $this->enfant->id, 'medecin_prescripteur' => 'Dr X', 'type_examen' => 'Biochimie', 'statut' => 'Terminé', 'valide_le' => now()]));
        $this->actingAs($this->utilisateur('Admin', $this->hopitalA));

        foreach (array_keys(Periode::CHOIX) as $choix) {
            $p = "periode={$choix}&du=2025-01-01&au=2026-04-20";
            foreach ($this->cles() as $cle) {
                $this->assertStringNotContainsString('SECRET', json_encode($this->rapport($cle, $p)));
            }
        }
        $this->get('/rapports/medicaux/tous/pdf')->assertOk()->assertHeader('content-type', 'application/pdf');

        $fichier = $this->get('/rapports/medicaux/tous/excel')->assertOk()->baseResponse->getFile()->getPathname();
        $classeur = \PhpOffice\PhpSpreadsheet\IOFactory::load($fichier);
        $this->assertSame(17, $classeur->getSheetCount());
        $feuille = $classeur->getSheetByName('Laboratoire')->toArray();
        $this->assertSame('Hôpital A', $feuille[0][0]);
        $this->assertSame(['Examens demandés', '1'], [$feuille[5][0], (string) $feuille[5][1]]);
        $this->assertStringNotContainsString('SECRET', json_encode(array_map(fn ($f) => $f->toArray(), $classeur->getAllSheets())));
    }

    public function test_le_tableau_de_bord_montre_les_graphiques_permis(): void
    {
        $titres = [];
        foreach (['Comptable', 'Infirmier', 'Technicien de laboratoire'] as $role) {
            $this->actingAs($this->utilisateur($role, $this->hopitalA));
            $this->get('/dashboard')->assertInertia(function (Assert $p) use ($role, &$titres) {
                // Sans droit sur les factures, ni montant à zéro ni courbe vide.
                $role === 'Comptable' ? $p->has('stats.revenus')->has('chart_data.revenus', 6) : $p->missing('stats.revenus')->missing('chart_data.revenus');
                $p->missing('graphiques')->loadDeferredProps(function (Assert $p) use ($role, &$titres) {
                    $titres[$role] = array_column($p->toArray()['props']['graphiques'], 'titre');
                });
            });
        }
        $this->assertContains('Facturé et encaissé', $titres['Comptable']);
        $this->assertNotContains('Examens de laboratoire', $titres['Comptable']);
        $this->assertContains('Passages aux urgences par gravité', $titres['Infirmier']);
        $this->assertNotContains('Facturé et encaissé', $titres['Infirmier']);
        $this->assertSame(['Examens de laboratoire'], $titres['Technicien de laboratoire']);
    }

    public function test_une_periode_se_decoupe_en_jours_en_semaines_ou_en_mois(): void
    {
        $de = fn (string $du, string $au) => new Periode(Carbon::parse($du), Carbon::parse($au));
        $this->assertCount(31, $de('2026-03-01', '2026-03-31')->etiquettes());
        $semaines = $de('2026-02-04', '2026-04-20'); // un mercredi
        $this->assertSame(['Sem. du 04/02', 'Sem. du 09/02'], array_slice($semaines->etiquettes(), 0, 2));
        $this->assertSame('2026-02-09', $semaines->bornes()[0][1]->toDateString());
        $this->assertCount(12, $de('2025-05-10', '2026-04-20')->etiquettes());
        $this->assertSame(['2026-01-30', '2026-02-28'], [$de('2026-03-01', '2026-03-30')->precedente()->debut->toDateString(), $de('2026-03-01', '2026-03-30')->precedente()->fin->toDateString()]);
    }

    private function rapport(string $cle, string $periode = ''): array
    {
        $rapport = [];
        $this->get("/rapports/medicaux/{$cle}?{$periode}")->assertInertia(function (Assert $p) use (&$rapport) {
            $rapport = $p->toArray()['props']['rapport'];
        });

        return $rapport;
    }

    private function valeurs(array $rapport): array
    {
        return array_column($rapport['chiffres'], 'valeur', 'nom');
    }

    private function cles(): array
    {
        $cles = [];
        $this->get('/rapports/medicaux')->assertInertia(function (Assert $p) use (&$cles) {
            $cles = collect($p->toArray()['props']['parties'])->flatMap(fn ($x) => array_column($x['rapports'], 'cle'))->all();
        });

        return $cles;
    }
}
