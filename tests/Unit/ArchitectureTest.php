<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Tests\Unit;

use App\Droits\Droits;
use App\Modules\Registre;
use Illuminate\Support\Facades\Route;
use Symfony\Component\Finder\Finder;
use Tests\TestCase;

/** Garde les modules indépendants : ce test échoue dès qu'un module en utilise un autre sans le déclarer. */
class ArchitectureTest extends TestCase
{
    public function test_un_module_n_utilise_que_ses_dependances(): void
    {
        $erreurs = [];
        foreach (Registre::tous() as $module) {
            $permis = [$module::nom(), ...$this->toutesLesDependances($module)];
            foreach (Finder::create()->files()->in($module::chemin())->exclude('Tests')->name(['*.php', '*.vue', '*.js']) as $fichier) {
                preg_match_all('/(?:(?<!App\\\\)\bModules\\\\|@modules\/)(\w+)/', $fichier->getContents(), $utilises);
                foreach (array_diff(array_unique($utilises[1]), $permis) as $nom) {
                    $erreurs[] = "{$module::nom()}/{$fichier->getRelativePathname()} utilise {$nom}";
                }
            }
        }

        $this->assertSame([], $erreurs, 'Déclarez la dépendance, ou passez par un point d\'extension.');
    }

    public function test_le_noyau_ne_connait_aucun_module(): void
    {
        $fautifs = [];
        foreach (Finder::create()->files()->in(app_path())->name('*.php') as $fichier) {
            if (preg_match('/^use Modules\\\\/m', $fichier->getContents())) {
                $fautifs[] = $fichier->getRelativePathname();
            }
        }

        $this->assertSame([], $fautifs);
    }

    /** Un module vient après ses dépendances dans la liste : il ne peut donc pas y avoir de cycle. */
    public function test_les_modules_sont_ranges_sans_cycle(): void
    {
        $vus = [];
        foreach (Registre::tous() as $module) {
            $this->assertSame([], array_diff($module::dependances(), $vus), "{$module::nom()} est placé avant une de ses dépendances.");
            $this->assertFileExists($module::chemin('README.md'));
            $vus[] = $module;
        }

        $dossiers = array_map('basename', glob(base_path('modules/*'), GLOB_ONLYDIR));
        $this->assertEqualsCanonicalizing($dossiers, array_map(fn ($m) => $m::nom(), Registre::tous()));
    }

    /** Une page sans droit serait ouverte à tout le personnel : l'exception se déclare ici, avec sa raison. */
    public function test_chaque_page_exige_un_droit(): void
    {
        $sansDroit = [
            'groupe.tableau', // le contrôleur exige d'être directeur du groupe
            'rendezvous.notifications', // appelé par toutes les pages, rend une liste vide sans le droit
            'license.error', // affichée quand la licence bloque le reste
        ];
        $codes = app(Droits::class)->codes();
        $erreurs = [];
        foreach (Route::getRoutes() as $route) {
            if (! str_starts_with($route->getActionName(), 'Modules\\') || ! in_array('auth', $route->gatherMiddleware(), true)) {
                continue;
            }
            $droits = array_map(fn ($m) => substr($m, 4), array_filter($route->gatherMiddleware(), fn ($m) => is_string($m) && str_starts_with($m, 'can:')));
            if (! $droits && ! in_array($route->getName(), $sansDroit, true)) {
                $erreurs[] = "{$route->uri()} n'exige aucun droit";
            }
            foreach (array_diff($droits, $codes) as $inconnu) {
                $erreurs[] = "{$route->uri()} exige {$inconnu}, que droits() ne déclare pas";
            }
        }

        $this->assertSame([], $erreurs);
    }

    /** Le nom d'un modèle est enregistré en base sans son module : il doit être unique. */
    public function test_les_noms_de_modeles_sont_uniques(): void
    {
        $noms = array_map(fn (string $f) => basename($f, '.php'), [...glob(app_path('Models/*.php')), ...glob(base_path('modules/*/Models/*.php'))]);

        $this->assertSame([], array_keys(array_filter(array_count_values($noms), fn (int $n) => $n > 1)));
    }

    private function toutesLesDependances(string $module): array
    {
        return collect($module::dependances())->flatMap(fn (string $d) => [$d::nom(), ...$this->toutesLesDependances($d)])->unique()->all();
    }
}
