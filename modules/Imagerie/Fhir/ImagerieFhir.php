<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Imagerie\Fhir;

use App\Support\Fhir\Ressource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Modules\Imagerie\Models\DemandeImagerie;

class ImagerieFhir extends Ressource
{
    public function requete(): Builder
    {
        return DemandeImagerie::query()->with('interprete:id,name');
    }

    /** @param  DemandeImagerie  $d */
    public function convertir(Model $d): array
    {
        return [
            'identifier' => [['value' => $d->num_demande]],
            'status' => [DemandeImagerie::DEMANDE => 'registered', DemandeImagerie::REALISE => 'partial', DemandeImagerie::INTERPRETE => 'final'][$d->statut],
            'category' => [['coding' => [$this->code('http://terminology.hl7.org/CodeSystem/v2-0074', 'RAD', 'Radiology')]]],
            'code' => ['text' => "{$d->modalite}, {$d->region}"],
            'subject' => $this->patient($d->patient_id),
            'effectiveDateTime' => ($d->realise_le ?? $d->created_at)->toIso8601String(),
            'issued' => $d->interprete_le?->toIso8601String(),
            'resultsInterpreter' => $d->interprete ? [['display' => $d->interprete->name]] : [],
            'conclusion' => $d->conclusion,
        ];
    }
}
