<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Tests\Feature;

use App\Models\Service;
use App\Models\User;
use App\Support\Feuille;
use Database\Seeders\DemoDataSeeder;
use Database\Seeders\TestDataSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Excel as Format;
use Maatwebsite\Excel\Facades\Excel;
use Modules\Administration\Models\Agent;
use Modules\Patients\Models\Patient;
use Modules\Stock\Models\Fournisseur;
use Modules\Stock\Models\Produit;

/** Recherche, filtres, pages, export et import de toutes les listes. */
class TableauxTest extends HospitalTestCase
{
    /** adresse => ressource */
    private const LISTES = [
        'patients' => 'PATIENTS', 'admissions' => 'ADMISSIONS', 'consultations' => 'DMI', 'fiches' => 'CONSTANTES', 'ordonnances' => 'ORDONNANCES', 'labo' => 'LABO', 'modeles-examen' => 'MODELES_LABO',
        'imagerie' => 'IMAGERIE', 'maternite' => 'MATERNITE', 'diagnostics' => 'DIAGNOSTICS', 'catalogue-diagnostics' => 'CODES_DIAGNOSTIC', 'chambres' => 'CHAMBRES', 'hebergements' => 'HEBERGEMENTS',
        'produits' => 'PRODUITS', 'fournisseurs' => 'FOURNISSEURS', 'commandes' => 'COMMANDES', 'receptions' => 'RECEPTIONS', 'pharmacie' => 'DELIVRANCES', 'pharmacie/delivrances' => 'DELIVRANCES',
        'factures' => 'FACTURES', 'tarifs' => 'TARIFS', 'entreprises' => 'PAYEURS', 'comptes' => 'COMPTES', 'caisse' => 'CAISSE', 'agents' => 'AGENTS', 'services' => 'SERVICES', 'contrats' => 'CONTRATS', 'conges' => 'CONGES',
        'equipements' => 'EQUIPEMENTS', 'demandes-materiel' => 'DEMANDES_MATERIEL', 'transferts' => 'TRANSFERTS', 'transferts?sens=envoyes' => 'TRANSFERTS', 'confidentialite' => 'ACCES', 'acces-urgence' => 'BRIS_DE_GLACE',
        'audit-logs' => 'AUDIT', 'platform/users' => 'UTILISATEURS',
    ];

    private const IMPORTS = ['patients', 'fournisseurs', 'produits', 'chambres', 'equipements', 'tarifs', 'entreprises', 'services', 'agents', 'modeles-examen', 'codes-diagnostic', 'listes', 'contrats'];

    private function fichier(array $titres, array $lignes): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('import.xlsx', Excel::raw(new Feuille($titres, $lignes), Format::XLSX));
    }

    public function test_chaque_liste_se_cherche_se_filtre_et_s_exporte(): void
    {
        $this->seed([DemoDataSeeder::class, TestDataSeeder::class]);
        $this->actingAs(User::where('email', 'admin@sainte-marie.com')->first());

        foreach (array_keys(self::LISTES) as $adresse) {
            $lien = "/{$adresse}" . (str_contains($adresse, '?') ? '&' : '?');
            $outils = $this->get("{$lien}search=a&par=50")->assertOk()->assertSessionHasNoErrors()->viewData('page')['props']['outils'];
            $this->assertTrue($outils['excel'], $adresse);
            foreach ($outils['choix'] as $choix) {
                foreach (['tous', ...collect($choix['options'])->pluck('value')] as $valeur) {
                    $this->get($lien . http_build_query([$choix['cle'] => $valeur]))->assertOk()->assertSessionHasNoErrors();
                }
            }
            $dates = $outils['dates'] ? '&du=2020-01-01&au=2030-12-31' : '';
            $this->get("{$lien}excel=1&search=a{$dates}")->assertOk()->assertDownload();
        }
        // L'agenda et le planning s'exportent sur les jours affichés.
        $this->get('/rendezvous?excel=1')->assertOk()->assertDownload();
        $this->get('/gardes?excel=1')->assertOk()->assertDownload();
        $this->get('/listes/export')->assertOk()->assertDownload();
    }

    public function test_exporter_et_importer_demandent_leur_propre_droit(): void
    {
        $admin = $this->utilisateur('Admin', $this->hopitalA);
        foreach (self::LISTES as $adresse => $ressource) {
            $this->assertTrue($admin->can("{$ressource}:EXPORT"), $ressource);
        }
        // Lire une liste ne donne pas le droit d'en emporter le fichier.
        $this->actingAs($this->utilisateur('Médecin', $this->hopitalA));
        $this->get('/patients')->assertOk();
        $this->get('/patients?excel=1')->assertForbidden();
        $this->get('/consultations?excel=1')->assertForbidden();
        $this->get('/patients/import/modele')->assertForbidden();
        $this->post('/patients/import')->assertForbidden();

        $this->actingAs($this->utilisateur('Pharmacien', $this->hopitalA));
        $this->get('/produits?excel=1')->assertOk();
        $this->get('/produits/import/modele')->assertOk();
        $this->get('/tarifs/import/modele')->assertForbidden();
    }

    public function test_l_export_suit_les_filtres_et_reste_dans_l_hopital(): void
    {
        foreach ([[$this->hopitalA, 'Alpha'], [$this->hopitalA, 'Bravo'], [$this->hopitalB, 'Alpha voisin']] as [$h, $nom]) {
            Fournisseur::create(['nom_four' => $nom, 'telephone' => '1', 'adresse' => 'x', 'dateCreation' => '2026-01-01', 'proprietaite_id' => $h->id]);
        }
        $this->actingAs($this->utilisateur('Admin', $this->hopitalA));
        $lignes = Excel::toArray(new class {}, $this->get('/fournisseurs?search=alph&excel=1')->assertOk()->getFile()->getPathname(), null, Format::XLSX)[0];

        $this->assertSame([['Fournisseur', 'Téléphone', 'Adresse', 'Enregistré le'], ['Alpha', '1', 'x', '01/01/2026']], $lignes);
        $this->assertDatabaseHas('activity_log', ['description' => 'Export Excel : fournisseurs']);
        $this->get('/fournisseurs?par=7')->assertSessionHasErrors('par');
    }

    /** Le modèle téléchargé, renvoyé tel quel, doit passer : son exemple respecte les règles. */
    public function test_chaque_modele_s_importe_tel_quel(): void
    {
        $this->actingAs($this->utilisateur('Admin', $this->hopitalA));
        foreach (self::IMPORTS as $nom) {
            if ($nom === 'contrats') {
                $this->assertGreaterThan(0, Agent::count());
            }
            $modele = $this->get("/{$nom}/import/modele")->assertOk()->getFile()->getPathname();
            $this->post("/{$nom}/import", ['fichier' => new UploadedFile($modele, 'modele.xlsx', null, null, true)])->assertSessionHasNoErrors()->assertSessionHas('success');
        }
        $this->assertSame('1990-03-15', Patient::first()->date_naissance->toDateString());
        $this->assertSame([100, 'Stock initial'], [(int) Produit::first()->quantite, DB::table('lots_produit')->value('numero_lot')]);
        $this->assertSame('jean@exemple.org', Agent::first()->user->email);
        $this->assertSame($this->hopitalA->id, Service::first()->proprietaite_id);
        $this->assertDatabaseHas('maintenances', ['description' => 'Entretien périodique']);
    }

    public function test_une_ligne_fausse_et_rien_n_est_importe(): void
    {
        $this->actingAs($this->utilisateur('Admin', $this->hopitalA));
        $titres = ['Prestation', 'Service', 'Prix', 'Devise', 'Actif'];
        $envoyer = fn (array $lignes, ?array $t = null) => $this->post('/tarifs/import', ['fichier' => $this->fichier($t ?? $titres, $lignes)]);

        $envoyer([['Écho', 'Imagerie', 25, 'USD', 'Oui'], ['Scanner', 'Inconnu', 90, 'USD', 'Oui'], ['Écho', 'Imagerie', 30, 'USD', 'Oui']])
            ->assertInvalid(['fichier' => "À corriger :\nLigne 3"])->assertInvalid(['fichier' => 'Ligne 4']);
        $this->assertDatabaseCount('tarifs', 0);

        $envoyer([['Écho', 25]], ['Prestation', 'Prix'])->assertInvalid(['fichier' => 'Colonnes absentes : Service']);

        $envoyer([['Écho', 'Imagerie', '25,5', null, 'non']])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('tarifs', ['libelle' => 'Écho', 'prix' => 25.5, 'devise' => 'USD', 'actif' => false, 'proprietaite_id' => $this->hopitalA->id]);
    }

    public function test_un_patient_deja_connu_n_est_pas_importe_deux_fois(): void
    {
        $this->actingAs($this->utilisateur('Admin', $this->hopitalA));
        $titres = ['Nom complet', 'Sexe', 'Date de naissance', 'Âge', 'Adresse', 'Téléphone', 'E-mail', 'Type', 'Entreprise', 'Identité de santé', 'Contact d\'urgence', 'Téléphone du contact'];
        // Un fichier avec des colonnes médicales en trop reste accepté pour qui ne peut pas les modifier.
        $ligne = ['Kabila Rose', 'Féminin', null, 30, 'Goma', '099', null, null, null, null, null, null];
        $medical = auth()->user()->can('ANTECEDENTS:UPDATE') ? ['Groupe sanguin', 'Allergies', 'Antécédents'] : [];
        $envoyer = fn () => $this->post('/patients/import', ['fichier' => $this->fichier([...$titres, ...$medical], [[...$ligne, ...array_fill(0, count($medical), null)]])]);

        $envoyer()->assertSessionHasNoErrors();
        $this->assertSame(['F', 'Privé'], [Patient::first()->sexe, Patient::first()->type_pat]);
        $envoyer()->assertInvalid(['fichier' => 'a déjà un dossier']);
        $this->assertSame(1, Patient::count());
    }
}
