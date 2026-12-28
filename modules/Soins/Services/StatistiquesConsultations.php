<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Soins\Services;

use App\Modules\Statistiques;
use App\Support\Graphique;
use App\Support\Periode;
use Modules\Soins\Models\Consultation;
use Modules\Soins\Models\Ordonnance;

class StatistiquesConsultations extends Statistiques
{
    public function titre(): string
    {
        return 'Consultations et prescriptions';
    }

    public function aide(): string
    {
        return 'Consultations, ordonnances et médicaments les plus prescrits.';
    }

    public function droit(): string
    {
        return 'DMI:READ';
    }

    public function partie(): string
    {
        return 'Soins';
    }

    public function chiffres(Periode $periode): array
    {
        $consultations = $periode->filtrer(Consultation::query(), 'dateCreation');
        $total = (clone $consultations)->count();
        $ordonnances = $periode->filtrer(Ordonnance::query(), 'datedes');
        $prescrites = (clone $ordonnances)->count();
        $lignes = (clone $ordonnances)->join('ordonnance_lignes', 'ordonnance_lignes.ordonnance_id', '=', 'ordonnances.id')->count();

        return [
            'Consultations' => $this->nombre($total),
            'Patients vus' => $this->nombre((clone $consultations)->distinct()->count('numP')),
            'Consultations signées' => $this->taux((clone $consultations)->whereNotNull('valide_le')->count(), $total),
            'Ordonnances' => $this->nombre($prescrites),
            'Médicaments par ordonnance' => $this->nombre($prescrites ? round($lignes / $prescrites, 1) : null),
        ];
    }

    public function graphiques(Periode $periode): array
    {
        $lignes = $periode->filtrer(Ordonnance::query(), 'datedes')->join('ordonnance_lignes', 'ordonnance_lignes.ordonnance_id', '=', 'ordonnances.id')
            ->leftJoin('produits', 'produits.id', '=', 'ordonnance_lignes.produit_id');

        return [
            $this->activite($periode),
            Graphique::classement('Médicaments les plus prescrits', $this->parValeur($lignes, 'coalesce(produits.designation_prod, ordonnance_lignes.medicament)'), 'Nombre de prescriptions.'),
            $this->parAge('Consultations par âge et sexe', $periode->filtrer(Consultation::query(), 'dateCreation'), 'dateCreation', 'numP'),
        ];
    }

    public function parSoignant(Periode $periode): array
    {
        $consultations = $periode->filtrer(Consultation::query(), 'dateCreation')->leftJoin('users', 'users.id', '=', 'consultations.prescripteur_id');

        return [Graphique::classement('Consultations par médecin', $this->parValeur($consultations, 'users.name', maximum: 20))];
    }

    public function tableauDeBord(Periode $periode): array
    {
        return [$this->activite($periode)];
    }

    private function activite(Periode $periode): array
    {
        return Graphique::courbe('Consultations et ordonnances', $periode->etiquettes(), [
            'Consultations' => $periode->serie(Consultation::query(), 'dateCreation'),
            'Ordonnances' => $periode->serie(Ordonnance::query(), 'datedes'),
        ]);
    }
}
