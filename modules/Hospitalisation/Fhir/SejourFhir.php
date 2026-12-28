<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Hospitalisation\Fhir;

use App\Support\Fhir\Ressource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Modules\Hospitalisation\Models\Hebergement;

class SejourFhir extends Ressource
{
    public function requete(): Builder
    {
        return Hebergement::query();
    }

    /** @param  Hebergement  $h */
    public function convertir(Model $h): array
    {
        return [
            'status' => $h->dateSortie ? 'finished' : 'in-progress',
            'class' => $this->code('http://terminology.hl7.org/CodeSystem/v3-ActCode', 'IMP', 'inpatient encounter'),
            'subject' => $this->patient($h->patient_id),
            'period' => ['start' => Carbon::parse($h->dateCreation)->toDateString(), 'end' => $h->dateSortie ? Carbon::parse($h->dateSortie)->toDateString() : null],
            'reasonCode' => [['text' => $h->motif]],
            'location' => [['location' => ['display' => "Chambre {$h->numero}"]]],
        ];
    }
}
