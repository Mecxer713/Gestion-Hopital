<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Laboratoire\Fhir;

use App\Support\Fhir\Ressource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Modules\Laboratoire\Models\ExamenLabo;

class ExamenFhir extends Ressource
{
    public function requete(): Builder
    {
        return ExamenLabo::query()->with('resultats:id,examen_labo_id');
    }

    /** @param  ExamenLabo  $e */
    public function convertir(Model $e): array
    {
        return [
            'identifier' => [['value' => $e->num_examen]],
            'status' => $e->statut === 'Terminé' ? 'final' : 'registered',
            'category' => [['coding' => [$this->code('http://terminology.hl7.org/CodeSystem/v2-0074', 'LAB', 'Laboratory')]]],
            'code' => ['text' => $e->type_examen],
            'subject' => $this->patient($e->patient_id),
            'effectiveDateTime' => $e->created_at->toIso8601String(),
            'issued' => $e->statut === 'Terminé' ? $e->updated_at->toIso8601String() : null,
            'result' => $e->resultats->map(fn ($r) => ['reference' => "Observation/labo-{$r->id}"])->all(),
        ];
    }
}
