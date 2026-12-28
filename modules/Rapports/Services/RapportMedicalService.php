<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Rapports\Services;

use App\Models\User;
use App\Modules\Statistiques;
use App\Support\Periode;

/** Rapports médicaux : chaque module actif apporte le sien par le point d'extension « statistiques ». */
class RapportMedicalService
{
    const PARTIES = ['Parcours du patient', 'Soins', 'Examens et pharmacie', 'Moyens'];

    /** Rapports que cette personne peut ouvrir. @return array<string, Statistiques> */
    public function pour(User $user): array
    {
        return array_filter(Statistiques::pour($user), fn (Statistiques $s) => $s->medical());
    }

    /** Chiffres clés de chaque rapport, rangés par partie. */
    public function sommaire(User $user, Periode $periode): array
    {
        $parties = array_fill_keys(self::PARTIES, []);
        foreach ($this->pour($user) as $cle => $s) {
            $parties[$s->partie()][] = [...$this->entete($cle, $s), 'chiffres' => $this->chiffres($s, $periode)];
        }

        return collect($parties)->filter()->map(fn (array $rapports, string $titre) => ['titre' => $titre, 'rapports' => $rapports])->values()->all();
    }

    public function detail(string $cle, Statistiques $s, User $user, Periode $periode): array
    {
        return [
            ...$this->entete($cle, $s),
            'chiffres' => $this->chiffres($s, $periode),
            'etat' => $this->liste($s->etat()),
            'graphiques' => [...$s->graphiques($periode), ...($user->can('RAPPORTS_MEDICAUX:STAFF') ? $s->parSoignant($periode) : [])],
            'tableaux' => $s->tableaux($periode),
        ];
    }

    private function entete(string $cle, Statistiques $s): array
    {
        return ['cle' => $cle, 'titre' => $s->titre(), 'aide' => $s->aide()];
    }

    /** Chaque chiffre avec celui de la période précédente. */
    private function chiffres(Statistiques $s, Periode $periode): array
    {
        $avant = $s->chiffres($periode->precedente());

        return array_map(fn (array $c) => [...$c, 'avant' => $avant[$c['nom']]['valeur'] ?? null], $this->liste($s->chiffres($periode)));
    }

    private function liste(array $chiffres): array
    {
        return array_map(fn (string $nom, array $c) => ['nom' => $nom, ...$c], array_keys($chiffres), $chiffres);
    }
}
