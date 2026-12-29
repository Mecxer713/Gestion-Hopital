<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Patients\Imports;

use App\Support\Import;
use App\Support\Tenant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Patients\Http\Requests\StorePatientRequest;
use Modules\Patients\Models\Patient;

/** Dossiers administratifs depuis Excel. Les colonnes médicales n'existent que pour qui peut les modifier. */
class PatientsImport extends Import
{
    public function nom(): string
    {
        return 'patients';
    }

    public function colonnes(): array
    {
        return [
            'nom_pat' => ['Nom complet', 'Marie Exemple'], 'sexe' => ['Sexe', 'F'], 'date_naissance:date' => ['Date de naissance', '15/03/1990'], 'age_pat' => ['Âge', null], 'adresse_pat' => ['Adresse', '12 avenue du Marché'], 'tel_pat' => ['Téléphone', '0990000000'],
            'email' => ['E-mail', null], 'type_pat' => ['Type', 'Privé'], 'entreprise_id' => ['Entreprise', null], 'ins' => ['Identité de santé', null], 'contact_urgence_nom' => ['Contact d\'urgence', null], 'contact_urgence_tel' => ['Téléphone du contact', null],
            ...($this->medical() ? ['groupe_sanguin' => ['Groupe sanguin', null], 'allergies' => ['Allergies', null], 'antecedents' => ['Antécédents', null]] : []),
        ];
    }

    public function preparer(array $ligne): array
    {
        if ($ligne['nom_pat'] && $ligne['tel_pat'] && Patient::where(['nom_pat' => $ligne['nom_pat'], 'tel_pat' => $ligne['tel_pat']])->exists()) {
            throw ValidationException::withMessages(['nom_pat' => "« {$ligne['nom_pat']} » a déjà un dossier avec ce téléphone."]);
        }
        // Un payeur inconnu garde son nom : le contrôle refuse alors la ligne.
        $payeur = $ligne['entreprise_id'] === null ? null
            : DB::table('entreprises')->where(['proprietaite_id' => Tenant::id(), 'nom_entrep' => $ligne['entreprise_id'], 'deleted_at' => null])->value('id') ?? $ligne['entreprise_id'];

        return [
            'entreprise_id' => $payeur, 'type_pat' => $ligne['type_pat'] ?? ($payeur ? 'Abonné' : 'Privé'),
            'ins' => $ligne['ins'] === null ? null : Str::upper(preg_replace('/[\s\-.\/]+/', '', $ligne['ins'])),
            'sexe' => $ligne['sexe'] === null ? null : Str::upper(Str::substr($ligne['sexe'], 0, 1)),
        ] + $ligne;
    }

    public function regles(array $ligne): array
    {
        return StorePatientRequest::regles() + ($this->medical() ? StorePatientRequest::reglesMedicales() : []);
    }

    public function enregistrer(array $ligne): void
    {
        Patient::create($ligne);
    }

    private function medical(): bool
    {
        return auth()->user()->can('ANTECEDENTS:UPDATE');
    }
}
