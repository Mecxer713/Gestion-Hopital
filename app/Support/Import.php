<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use Throwable;

/**
 * Import d'une liste depuis Excel. Tout est enregistré ou rien : une seule ligne fausse
 * et le fichier est rendu avec le numéro des lignes à corriger.
 */
abstract class Import
{
    const MAXIMUM = 2000;

    /** Ce qui est importé, au pluriel : « fournisseurs ». */
    abstract public function nom(): string;

    /**
     * Colonnes du modèle, dans l'ordre : champ => [titre, exemple]. Un champ de type date
     * se termine par « :date », un oui ou non par « :ouinon ».
     *
     * @return array<string, array{0: string, 1: mixed}>
     */
    abstract public function colonnes(): array;

    /** Mêmes règles que le formulaire. */
    abstract public function regles(array $ligne): array;

    abstract public function enregistrer(array $ligne): void;

    /** Complète une ligne avant son contrôle, par exemple un nom de service changé en numéro. */
    public function preparer(array $ligne): array
    {
        return $ligne;
    }

    public function modele(): Feuille
    {
        return new Feuille(array_column($this->colonnes(), 0), [array_column($this->colonnes(), 1)]);
    }

    /** @return int nombre de lignes enregistrées */
    public function importer(UploadedFile $fichier): int
    {
        $lignes = $this->lire($fichier);
        $titres = collect($this->colonnes())->mapWithKeys(fn (array $c, string $champ) => [Str::before($champ, ':') => "« {$c[0]} »"])->all();
        $erreurs = [];

        DB::beginTransaction();
        try {
            foreach ($lignes as $numero => $ligne) {
                try {
                    // L'enregistrement au fil des lignes fait aussi trouver les doublons du fichier.
                    $ligne = $this->preparer($ligne);
                    $this->enregistrer(Validator::make($ligne, $this->regles($ligne), [], $titres)->validate());
                } catch (ValidationException $e) {
                    $erreurs[] = "Ligne {$numero} : " . implode(' ', $e->validator->errors()->all());
                }
            }
            $erreurs ? DB::rollBack() : DB::commit();
        } catch (Throwable $e) {
            DB::rollBack();
            throw $e;
        }
        if ($erreurs) {
            $suite = count($erreurs) > 15 ? "\nEt " . (count($erreurs) - 15) . ' autre(s) ligne(s).' : '';
            throw ValidationException::withMessages(['fichier' => "Rien n'a été enregistré. À corriger :\n" . implode("\n", array_slice($erreurs, 0, 15)) . $suite]);
        }

        return count($lignes);
    }

    /** @return array<int, array<string, mixed>> numéro de ligne Excel => champs */
    private function lire(UploadedFile $fichier): array
    {
        try {
            $feuille = Excel::toArray(new class {}, $fichier)[0] ?? [];
        } catch (Throwable) {
            throw ValidationException::withMessages(['fichier' => 'Ce fichier ne s\'ouvre pas. Enregistrez-le au format Excel (.xlsx).']);
        }
        $cle = fn ($titre) => Str::slug((string) $titre);
        $places = array_flip(array_map($cle, array_shift($feuille) ?? []));
        $manquantes = array_filter(array_column($this->colonnes(), 0), fn (string $titre) => ! isset($places[$cle($titre)]));
        if ($manquantes) {
            throw ValidationException::withMessages(['fichier' => 'Colonnes absentes : ' . implode(', ', $manquantes) . '. Partez du modèle Excel, sans changer la première ligne.']);
        }

        $lignes = [];
        foreach ($feuille as $i => $cellules) {
            if (! array_filter($cellules, fn ($c) => $c !== null && trim((string) $c) !== '')) {
                continue;
            }
            foreach ($this->colonnes() as $champ => [$titre]) {
                [$nom, $type] = [...explode(':', $champ), ''];
                $lignes[$i + 2][$nom] = self::valeur($cellules[$places[$cle($titre)]] ?? null, $type);
            }
        }
        if (! $lignes) {
            throw ValidationException::withMessages(['fichier' => 'Ce fichier ne contient aucune ligne.']);
        }
        if (count($lignes) > self::MAXIMUM) {
            throw ValidationException::withMessages(['fichier' => 'Au plus ' . self::MAXIMUM . ' lignes par fichier. Coupez-le en plusieurs.']);
        }

        return $lignes;
    }

    private static function valeur(mixed $v, string $type): mixed
    {
        $v = is_string($v) ? trim($v) : $v;
        if ($v === null || $v === '') {
            return null;
        }
        if ($type === 'date') {
            if (is_numeric($v)) {
                return Date::excelToDateTimeObject((float) $v)->format('Y-m-d');
            }

            // Une date impossible reste telle quelle : le contrôle la refusera avec sa ligne.
            return preg_match('#^(\d{1,2})[/.-](\d{1,2})[/.-](\d{4})$#', (string) $v, $m) === 1 && checkdate((int) $m[2], (int) $m[1], (int) $m[3])
                ? Carbon::create((int) $m[3], (int) $m[2], (int) $m[1])->toDateString() : (string) $v;
        }
        if ($type === 'ouinon') {
            return match (Str::slug((string) $v)) {
                'oui', '1', 'vrai', 'true', 'x' => true, 'non', '0', 'faux', 'false' => false, default => (string) $v,
            };
        }
        if ($type === 'nombre') {
            return is_string($v) ? str_replace([' ', "\u{A0}", "\u{202F}", ','], ['', '', '', '.'], $v) : $v;
        }

        // Excel rend « 12 » en 12.0 et un téléphone en nombre : ici, tout est du texte.
        return is_float($v) && floor($v) === $v ? number_format($v, 0, '', '') : (string) $v;
    }
}
