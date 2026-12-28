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
use Modules\Soins\Models\Ordonnance;
use Modules\Soins\Models\OrdonnanceLigne;

/** Une ressource par médicament prescrit. */
class PrescriptionFhir extends Ressource
{
    public string $clePatient = 'ordonnances.patient_id';

    /** La jointure passe par Ordonnance : c'est elle qui porte le cloisonnement entre hôpitaux. */
    public function requete(): Builder
    {
        return OrdonnanceLigne::query()->select('ordonnance_lignes.*')
            ->joinSub(Ordonnance::query()->select('id', 'patient_id', 'num_ordonnance', 'datedes', 'nom_medecin'), 'ordonnances', 'ordonnances.id', '=', 'ordonnance_lignes.ordonnance_id')
            ->addSelect('ordonnances.patient_id', 'ordonnances.num_ordonnance', 'ordonnances.datedes', 'ordonnances.nom_medecin');
    }

    /** @param  OrdonnanceLigne  $l */
    public function convertir(Model $l): array
    {
        return [
            'status' => 'active',
            'intent' => 'order',
            'medicationCodeableConcept' => ['text' => $l->medicament],
            'subject' => $this->patient($l->patient_id),
            'authoredOn' => Carbon::parse($l->datedes)->toDateString(),
            'requester' => ['display' => $l->nom_medecin],
            'groupIdentifier' => ['value' => $l->num_ordonnance],
            'dosageInstruction' => [['text' => implode(', ', array_filter([$l->dose, $l->frequence, $l->duree ? "pendant {$l->duree}" : null, $l->instructions]))]],
            'dispenseRequest' => ['quantity' => ['value' => (float) $l->quantite]],
        ];
    }
}
