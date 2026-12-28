<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Rapports\Exports;

use Illuminate\Support\Carbon;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use PhpOffice\PhpSpreadsheet\Cell\StringValueBinder;

class RapportExport extends StringValueBinder implements FromArray, ShouldAutoSize, WithCustomValueBinder
{
    public function __construct(private array $rapport, private Carbon $mois)
    {
        // Texte forcé (pas de formule injectée), mais montants laissés en nombres.
        $this->setNumericConversion(false);
    }

    public function array(): array
    {
        $r = $this->rapport;

        return [
            ['Rapport du mois', $this->mois->translatedFormat('F Y')],
            ...($r['facture_par_service'] === null ? [] : [
                [],
                ['Facturé par service', 'Devise', 'Montant'],
                ...array_map(fn ($l) => [$l['service'], $l['devise'], $l['total']], $r['facture_par_service']),
                [],
                ['Encaissé par mode', 'Devise', 'Montant', 'Paiements'],
                ...array_map(fn ($l) => [$l['mode'], $l['devise'], $l['total'], $l['nombre']], $r['encaisse_par_mode']),
            ]),
            ...($r['activite'] === null ? [] : [
                [],
                ['Activité', 'Nombre'],
                ...array_map(fn ($nom, $nombre) => [$nom, $nombre], array_keys($r['activite']), $r['activite']),
            ]),
            ...($r['occupation'] ? [
                [],
                ['Occupation des lits', 'Nuits occupées', 'Nuits possibles', 'Taux (%)'],
                ["{$r['occupation']['lits']} lits", $r['occupation']['nuits_occupees'], $r['occupation']['nuits_possibles'], $r['occupation']['taux']],
            ] : []),
            ...($r['impayes'] === null ? [] : [
                [],
                ['Impayés au ' . now()->format('d/m/Y'), 'Devise', 'Reste dû', 'Documents'],
                ...array_map(fn ($l) => ['Patients', $l['devise'], $l['total'], $l['nombre']], $r['impayes']['patients']),
                ...array_map(fn ($l) => ['Entreprises (relevés émis)', $l['devise'], $l['total'], $l['nombre']], $r['impayes']['entreprises']),
                [],
                ['Facture', 'Date', 'Patient', 'Reste dû', 'Devise', 'Ancienneté (jours)'],
                ...array_map(fn ($f) => [$f['num_facture'], $f['date_facture'], $f['nom_patient'], $f['solde'], $f['devise'], $f['jours']], $r['impayes']['factures']),
            ]),
        ];
    }
}
