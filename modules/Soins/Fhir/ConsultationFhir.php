<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Soins\Fhir;

use App\Support\Fhir\Ressource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Modules\Soins\Models\Consultation;

class ConsultationFhir extends Ressource
{
    public string $clePatient = 'numP';

    public function requete(): Builder
    {
        return Consultation::query();
    }

    /** @param  Consultation  $c */
    public function convertir(Model $c): array
    {
        $jour = Carbon::parse($c->dateCreation)->toDateString();

        return [
            'status' => 'finished',
            'class' => $this->code('http://terminology.hl7.org/CodeSystem/v3-ActCode', 'AMB', 'ambulatory'),
            'subject' => $this->patient($c->numP),
            'period' => ['start' => $jour, 'end' => $jour],
            'reasonCode' => [['text' => $c->observation]],
        ];
    }
}
