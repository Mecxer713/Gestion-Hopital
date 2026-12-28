<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Echanges\Services;

use App\Modules\Extensions;
use App\Support\Fhir\Ressource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/** Lit les ressources que les modules actifs exposent, sans connaître ces modules. */
class ServeurFhir
{
    const VERSION = '4.0.1';

    /** @return array<string, array<string, Ressource>> type => source => ressource */
    public function ressources(): array
    {
        $types = [];
        foreach (Extensions::appeler('fhir') as $cle => $ressource) {
            [$type, $source] = explode(':', $cle);
            $types[$type][$source] = $ressource;
        }
        ksort($types);

        return $types;
    }

    /**
     * @param  array{patient?: ?int, identifier?: ?string, depuis?: ?Carbon}  $criteres
     * @return array{total: int, entrees: array<int, array{ressource: array, patient_id: ?int}>}
     */
    public function chercher(string $type, array $criteres, int $debut, int $nombre): array
    {
        $total = 0;
        $entrees = [];
        foreach ($this->ressources()[$type] as $source => $ressource) {
            $requete = $this->autorisees($ressource)
                ->when($criteres['patient'] ?? null, fn (Builder $q, $id) => $q->where($ressource->clePatient, $id))
                ->when($criteres['depuis'] ?? null, fn (Builder $q, $date) => $q->where($q->getModel()->qualifyColumn('updated_at'), '>=', $date))
                ->when($criteres['identifier'] ?? null, fn (Builder $q, $v) => $q->where(fn ($q) => $q->where('ins', $v)->orWhere('num_dossier', $v)));

            $compte = $requete->clone()->count();
            // Les sources d'un même type se suivent, comme une seule liste.
            $saut = max(0, $debut - $total);
            $reste = $nombre - count($entrees);
            if ($reste > 0 && $saut < $compte) {
                foreach ($requete->orderBy($requete->getModel()->getQualifiedKeyName())->offset($saut)->limit($reste)->get() as $modele) {
                    $entrees[] = $this->entree($type, $source, $ressource, $modele);
                }
            }
            $total += $compte;
        }

        return ['total' => $total, 'entrees' => $entrees];
    }

    /** @return array{ressource: array, patient_id: ?int}|null */
    public function lire(string $type, string $id): ?array
    {
        [$source, $cle] = array_pad(explode('-', $id, 2), 2, null);
        $ressource = $this->ressources()[$type][$source] ?? null;
        if (! $ressource || ! ctype_digit((string) $cle)) {
            return null;
        }
        $requete = $this->autorisees($ressource);
        $modele = $requete->where($requete->getModel()->getQualifiedKeyName(), $cle)->first();

        return $modele ? $this->entree($type, $source, $ressource, $modele) : null;
    }

    /** Un patient qui refuse le partage n'apparaît nulle part dans les échanges. */
    private function autorisees(Ressource $ressource): Builder
    {
        $requete = $ressource->requete()->whereNotNull($ressource->clePatient);
        foreach (Extensions::appeler('patients.refus', 'Partage') as $exclus) {
            $requete->whereNotIn($ressource->clePatient, $exclus);
        }

        return $requete;
    }

    private function entree(string $type, string $source, Ressource $ressource, Model $modele): array
    {
        $colonne = last(explode('.', $ressource->clePatient));

        return [
            'patient_id' => $modele->getAttribute($colonne),
            'ressource' => [
                'resourceType' => $type,
                'id' => "{$source}-{$modele->getKey()}",
                'meta' => ['lastUpdated' => $modele->updated_at?->toIso8601String() ?? now()->toIso8601String()],
                ...Ressource::nettoyer(array_map(fn ($v) => is_array($v) && array_is_list($v) ? array_values(array_filter($v)) : $v, $ressource->convertir($modele))),
            ],
        ];
    }
}
