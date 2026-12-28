<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Patients\Fhir;

use App\Support\Fhir\Ressource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Modules\Patients\Models\Patient;

class PatientFhir extends Ressource
{
    public string $clePatient = 'id';

    public function requete(): Builder
    {
        return Patient::query()->with('proprietaite:id,nom_firme');
    }

    /** @param  Patient  $p */
    public function convertir(Model $p): array
    {
        return [
            'identifier' => [
                $p->ins ? ['use' => 'official', 'system' => config('app.url') . '/fhir/ins', 'value' => $p->ins] : null,
                ['use' => 'usual', 'system' => config('app.url') . "/fhir/hopital-{$p->proprietaite_id}/dossier", 'value' => $p->num_dossier],
            ],
            'active' => true,
            'name' => [['text' => $p->nom_pat]],
            'telecom' => [
                $p->tel_pat ? ['system' => 'phone', 'value' => $p->tel_pat] : null,
                $p->email ? ['system' => 'email', 'value' => $p->email] : null,
            ],
            'gender' => ['M' => 'male', 'F' => 'female'][$p->sexe] ?? 'unknown',
            // Une naissance estimée d'après l'âge ne donne que l'année.
            'birthDate' => $p->date_naissance?->format($p->date_naissance_estimee ? 'Y' : 'Y-m-d'),
            'address' => $p->adresse_pat ? [['text' => $p->adresse_pat]] : [],
            'managingOrganization' => ['display' => $p->proprietaite?->nom_firme],
        ];
    }
}
