<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Diagnostics\Services;

use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Diagnostics\Models\CodeDiagnostic;

class CatalogueService
{
    /**
     * Ajoute ou met à jour les codes d'un fichier CSV : code, libelle, a_declarer (oui ou non).
     *
     * @return int nombre de codes lus
     */
    public function importer(string $chemin, int $hopital): int
    {
        $contenu = file_get_contents($chemin);
        if (! mb_check_encoding($contenu, 'UTF-8')) {
            $contenu = mb_convert_encoding($contenu, 'UTF-8', 'Windows-1252'); // CSV enregistré par Excel
        }
        $lignes = preg_split('/\R/', trim(preg_replace('/^\xEF\xBB\xBF/', '', $contenu)));
        $separateur = str_contains($lignes[0], ';') ? ';' : ',';
        $entete = array_map(fn ($c) => Str::of((string) $c)->ascii()->lower()->trim()->toString(), str_getcsv(array_shift($lignes), $separateur, '"', ''));
        if (array_diff(['code', 'libelle'], $entete)) {
            throw ValidationException::withMessages(['fichier' => 'La première ligne doit nommer les colonnes code et libelle.']);
        }

        $codes = [];
        foreach ($lignes as $i => $ligne) {
            if (trim($ligne) === '') {
                continue;
            }
            $valeurs = str_getcsv($ligne, $separateur, '"', '');
            $ligne = array_combine($entete, array_slice(array_pad($valeurs, count($entete), null), 0, count($entete)));
            $code = Str::upper(trim((string) $ligne['code']));
            $libelle = trim((string) $ligne['libelle']);
            if (! preg_match('/^[A-Z]\d[0-9A-Z](\.[0-9A-Z]{1,4})?$/', $code) || $libelle === '' || mb_strlen($libelle) > 255) {
                throw ValidationException::withMessages(['fichier' => 'Ligne ' . ($i + 2) . ' : code ou libellé incorrect. Rien n\'a été importé.']);
            }
            $codes[$code] = [
                'proprietaite_id' => $hopital, 'code' => $code, 'libelle' => $libelle,
                'a_declarer' => in_array(Str::lower(trim((string) ($ligne['a_declarer'] ?? ''))), ['oui', '1', 'true', 'x'], true),
                'actif' => true, 'created_at' => now(), 'updated_at' => now(),
            ];
        }

        // Un fichier sans la colonne a_declarer ne change pas les choix de l'hôpital.
        $colonnes = ['libelle', 'updated_at', ...(in_array('a_declarer', $entete, true) ? ['a_declarer'] : [])];
        foreach (array_chunk(array_values($codes), 500) as $lot) {
            CodeDiagnostic::upsert($lot, ['proprietaite_id', 'code'], $colonnes);
        }

        return count($codes);
    }
}
