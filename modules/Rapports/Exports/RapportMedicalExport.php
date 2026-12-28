<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Rapports\Exports;

use App\Support\Periode;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/** Une feuille par rapport. */
class RapportMedicalExport implements WithMultipleSheets
{
    public function __construct(private array $rapports, private Periode $periode, private string $hopital) {}

    public function sheets(): array
    {
        return array_map(fn (array $r) => new RapportMedicalFeuille($r, $this->periode, $this->hopital), $this->rapports);
    }
}
