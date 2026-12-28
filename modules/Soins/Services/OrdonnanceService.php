<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Soins\Services;

use App\Droits\Droits;
use App\Models\User;
use App\Notifications\Avis;
use App\Support\Numero;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Modules\Patients\Models\Patient;
use Modules\Soins\Models\Ordonnance;
use Modules\Stock\Models\Produit;

class OrdonnanceService
{
    public function __construct(private AllergieService $allergies) {}

    public function creer(array $data, array $lignes, bool $allergieConfirmee, int $hopital, ?User $auteur = null): Ordonnance
    {
        return DB::transaction(fn () => $this->remplir(new Ordonnance([
            'proprietaite_id' => $hopital,
            'prescripteur_id' => $auteur?->id,
            'num_ordonnance' => Numero::suivant($hopital, 'ordonnance', 'ORD', 'ordonnances', 'num_ordonnance'),
        ]), $data, $lignes, $allergieConfirmee));
    }

    public function modifier(Ordonnance $ordonnance, array $data, array $lignes, bool $allergieConfirmee): Ordonnance
    {
        return DB::transaction(function () use ($ordonnance, $data, $lignes, $allergieConfirmee) {
            $ordonnance = Ordonnance::lockForUpdate()->findOrFail($ordonnance->id);
            $this->exigerModifiable($ordonnance);

            return $this->remplir($ordonnance, $data, $lignes, $allergieConfirmee);
        });
    }

    public function signer(Ordonnance $ordonnance, User $medecin): void
    {
        $ordonnance->valider($medecin, ['prescripteur_id' => $ordonnance->prescripteur_id ?? $medecin->id]);
        Avis::envoyer(app(Droits::class)->personnes('DELIVRANCES:VALIDATE', $ordonnance->proprietaite_id), 'Ordonnance à préparer', "Ordonnance {$ordonnance->num_ordonnance}",
            Route::has('delivrances.create') ? route('delivrances.create', $ordonnance, false) : null);
    }

    public function exigerModifiable(Ordonnance $ordonnance): void
    {
        if ($refus = $ordonnance->verrou()) {
            throw ValidationException::withMessages(['ordonnance' => $refus]);
        }
    }

    private function remplir(Ordonnance $ordonnance, array $data, array $lignes, bool $allergieConfirmee): Ordonnance
    {
        $patient = Patient::findOrFail($data['patient_id']);
        $produits = Produit::whereIn('id', array_filter(array_column($lignes, 'produit_id')))->get()->keyBy('id');

        $lignes = array_map(fn (array $l) => [
            'produit_id' => $l['produit_id'] ?? null,
            'medicament' => $produits->get($l['produit_id'] ?? 0)?->designation_prod ?? $l['medicament'],
            ...collect($l)->only(['dose', 'frequence', 'duree', 'quantite', 'instructions'])->all(),
        ], array_values($lignes));

        $alerte = $this->allergies->verifier($patient, array_column($lignes, 'medicament'), $allergieConfirmee);

        $ordonnance->fill([
            'patient_id' => $patient->id,
            'nom_malade' => $patient->nom_pat,
            'age' => (int) $patient->age_pat,
            'sexe' => $patient->sexe ?? 'Non précisé',
            'poids' => $data['poids'] ?? null,
            'datedes' => $data['datedes'],
            'nom_medecin' => $data['nom_medecin'],
            'medicaments' => $this->texte($lignes),
            'prix_tot' => number_format(collect($lignes)->sum(fn ($l) => $l['quantite'] * (float) $produits->get($l['produit_id'])?->prix_unitaire), 2, '.', ''),
            'alerte_allergie' => $alerte,
        ])->save();

        $ordonnance->lignes()->delete();
        $ordonnance->lignes()->createMany($lignes);

        return $ordonnance;
    }

    /** Texte repris sur l'ordonnance imprimée et dans les listes. */
    private function texte(array $lignes): string
    {
        return collect($lignes)->map(function (array $l, int $i) {
            $posologie = implode(', ', array_filter([$l['dose'] ?? null, $l['frequence'] ?? null, isset($l['duree']) ? "pendant {$l['duree']}" : null]));

            return ($i + 1) . '. ' . $l['medicament']
                . ($posologie ? " : {$posologie}" : '')
                . " (quantité : {$l['quantite']})"
                . (empty($l['instructions']) ? '' : "\n    {$l['instructions']}");
        })->implode("\n");
    }
}
