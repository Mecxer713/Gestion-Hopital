<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Diagnostics\Services;

use App\Modules\Statistiques;
use App\Support\Graphique;
use App\Support\Periode;
use Illuminate\Database\Eloquent\Builder;
use Modules\Diagnostics\Models\Diagnostic;

class StatistiquesMorbidite extends Statistiques
{
    public function titre(): string
    {
        return 'Maladies et surveillance';
    }

    public function aide(): string
    {
        return 'Maladies les plus fréquentes et maladies à déclarer.';
    }

    public function droit(): string
    {
        return 'DIAGNOSTICS:READ';
    }

    public function partie(): string
    {
        return 'Soins';
    }

    public function chiffres(Periode $periode): array
    {
        $cas = $periode->filtrer($this->cas(), 'date');
        $total = (clone $cas)->count();

        return [
            'Diagnostics posés' => $this->nombre($total),
            'Patients concernés' => $this->nombre((clone $cas)->distinct()->count('patient_id')),
            'Maladies différentes' => $this->nombre((clone $cas)->distinct()->count('code_diagnostic_id')),
            'Diagnostics confirmés' => $this->taux((clone $cas)->where('certitude', 'Confirmé')->count(), $total),
            'Cas à déclarer' => $this->nombre((clone $cas)->where('codes_diagnostic.a_declarer', true)->count()),
        ];
    }

    public function graphiques(Periode $periode): array
    {
        $cas = $periode->filtrer($this->cas(), 'date');

        return [
            $this->frequentes($periode),
            $this->evolution('Évolution des maladies les plus fréquentes', $periode, $this->cas()),
            $this->evolution('Maladies à déclarer', $periode, $this->cas()->where('codes_diagnostic.a_declarer', true)),
            $this->parAge('Cas par âge et sexe', $cas, 'date'),
            Graphique::parts('Certitude', $this->parValeur($cas, 'certitude', Diagnostic::CERTITUDES)),
        ];
    }

    public function tableaux(Periode $periode): array
    {
        $lignes = $periode->filtrer($this->cas(), 'date')->toBase()
            ->selectRaw("codes_diagnostic.code as code, codes_diagnostic.libelle as libelle, count(*) as cas, count(distinct patient_id) as patients, sum(case when certitude = 'Confirmé' then 1 else 0 end) as confirmes, max(case when codes_diagnostic.a_declarer then 1 else 0 end) as declarer")
            ->groupBy('codes_diagnostic.code', 'codes_diagnostic.libelle')->orderByDesc('cas')->orderBy('code')->limit(100)->get();

        return [[
            'titre' => 'Cas par maladie',
            'colonnes' => [['key' => 'code', 'label' => 'Code'], ['key' => 'libelle', 'label' => 'Maladie'], ['key' => 'declarer', 'label' => 'À déclarer'], ['key' => 'patients', 'label' => 'Patients', 'droite' => true], ['key' => 'confirmes', 'label' => 'Confirmés', 'droite' => true], ['key' => 'cas', 'label' => 'Cas', 'droite' => true]],
            'lignes' => $lignes->map(fn ($l) => [
                'code' => $l->code, 'libelle' => $l->libelle, 'declarer' => $l->declarer ? 'Oui' : 'Non', 'patients' => (int) $l->patients, 'confirmes' => (int) $l->confirmes, 'cas' => (int) $l->cas,
            ])->all(),
        ]];
    }

    public function tableauDeBord(Periode $periode): array
    {
        return [$this->frequentes($periode)];
    }

    private function frequentes(Periode $periode): array
    {
        return Graphique::classement('Maladies les plus fréquentes', $this->parValeur($periode->filtrer($this->cas(), 'date'), 'codes_diagnostic.libelle'), 'Diagnostics posés, dix premières maladies.');
    }

    /** Une courbe pour chacune des cinq premières maladies. */
    private function evolution(string $titre, Periode $periode, Builder $cas): array
    {
        $noms = array_keys($this->parValeur($periode->filtrer(clone $cas, 'date'), 'codes_diagnostic.libelle', maximum: 5));

        return Graphique::courbe($titre, $periode->etiquettes(), $noms ? $periode->series($cas->whereIn('codes_diagnostic.libelle', $noms), 'date', 'codes_diagnostic.libelle', $noms) : [], 'Cinq premières maladies.');
    }

    private function cas(): Builder
    {
        return Diagnostic::query()->join('codes_diagnostic', 'codes_diagnostic.id', '=', 'diagnostics.code_diagnostic_id');
    }
}
