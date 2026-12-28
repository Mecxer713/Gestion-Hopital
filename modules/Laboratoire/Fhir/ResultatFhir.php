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
use Modules\Laboratoire\Models\ResultatLabo;

class ResultatFhir extends Ressource
{
    public string $clePatient = 'examens.patient_id';

    /** La jointure passe par ExamenLabo : c'est lui qui porte le cloisonnement entre hôpitaux. */
    public function requete(): Builder
    {
        return ResultatLabo::query()->select('resultat_labos.*', 'examens.patient_id', 'examens.statut')
            ->joinSub(ExamenLabo::query()->select('id', 'patient_id', 'statut'), 'examens', 'examens.id', '=', 'resultat_labos.examen_labo_id');
    }

    /** @param  ResultatLabo  $r */
    public function convertir(Model $r): array
    {
        $valeur = str_replace([',', ' '], ['.', ''], (string) $r->valeur);
        $borne = fn ($v) => $v === null ? null : ['value' => (float) $v, 'unit' => $r->unite];

        return [
            'status' => $r->statut === 'Terminé' ? 'final' : 'preliminary',
            'category' => [['coding' => [$this->code('http://terminology.hl7.org/CodeSystem/observation-category', 'laboratory', 'Laboratory')]]],
            'code' => ['text' => $r->parametre],
            'subject' => $this->patient($r->patient_id),
            'effectiveDateTime' => $r->updated_at->toIso8601String(),
            ...(is_numeric($valeur) ? ['valueQuantity' => ['value' => (float) $valeur, 'unit' => $r->unite]] : ['valueString' => $r->valeur]),
            'interpretation' => $r->anormal ? [['coding' => [$this->code('http://terminology.hl7.org/CodeSystem/v3-ObservationInterpretation', 'A', 'Abnormal')]]] : [],
            'referenceRange' => $r->valeur_min !== null || $r->valeur_max !== null ? [['low' => $borne($r->valeur_min), 'high' => $borne($r->valeur_max)]] : [],
            'note' => $r->interpretation ? [['text' => $r->interpretation]] : [],
        ];
    }
}
