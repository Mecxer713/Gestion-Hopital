<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Urgences\Fhir;

use App\Support\Fhir\Ressource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Modules\Urgences\Models\Passage;

class PassageFhir extends Ressource
{
    public function requete(): Builder
    {
        return Passage::query();
    }

    /** @param  Passage  $p */
    public function convertir(Model $p): array
    {
        return [
            'status' => [Passage::ATTENTE => 'arrived', Passage::EN_COURS => 'in-progress', Passage::TERMINE => 'finished'][$p->statut],
            'class' => $p->file === 'Urgences'
                ? $this->code('http://terminology.hl7.org/CodeSystem/v3-ActCode', 'EMER', 'emergency')
                : $this->code('http://terminology.hl7.org/CodeSystem/v3-ActCode', 'AMB', 'ambulatory'),
            'subject' => $this->patient($p->patient_id),
            'period' => ['start' => $p->arrive_le->toIso8601String(), 'end' => $p->sorti_le?->toIso8601String()],
            'reasonCode' => [['text' => $p->motif]],
        ];
    }
}
