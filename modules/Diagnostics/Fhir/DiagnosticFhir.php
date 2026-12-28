<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Diagnostics\Fhir;

use App\Support\Fhir\Ressource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Modules\Diagnostics\Models\Diagnostic;

class DiagnosticFhir extends Ressource
{
    public function requete(): Builder
    {
        return Diagnostic::query()->with('code:id,code,libelle', 'auteur:id,name');
    }

    /** @param  Diagnostic  $d */
    public function convertir(Model $d): array
    {
        $statut = $d->certitude === 'Confirmé' ? 'confirmed' : 'provisional';

        return [
            'verificationStatus' => ['coding' => [$this->code('http://terminology.hl7.org/CodeSystem/condition-ver-status', $statut)]],
            'category' => [['coding' => [$this->code('http://terminology.hl7.org/CodeSystem/condition-category', 'encounter-diagnosis')]]],
            'code' => ['coding' => [$this->code('http://hl7.org/fhir/sid/icd-10', $d->code->code, $d->code->libelle)], 'text' => $d->code->libelle],
            'subject' => $this->patient($d->patient_id),
            'recordedDate' => $d->date->toDateString(),
            'recorder' => $d->auteur ? ['display' => $d->auteur->name] : null,
        ];
    }
}
