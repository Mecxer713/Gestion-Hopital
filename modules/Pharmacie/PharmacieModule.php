<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Pharmacie;

use App\Modules\Extensions;
use App\Modules\Module;
use App\Support\Etiquette;
use Modules\Facturation\FacturationModule;
use Modules\Facturation\Models\Facture;
use Modules\Pharmacie\Models\Delivrance;
use Modules\Pharmacie\Services\StatistiquesDelivrances;
use Modules\Soins\Models\Ordonnance;
use Modules\Soins\SoinsModule;
use Modules\Stock\StockModule;

class PharmacieModule extends Module
{
    public static function description(): string
    {
        return 'Délivrance des ordonnances : sortie du stock et facture prête pour la caisse.';
    }

    public static function dependances(): array
    {
        return [SoinsModule::class, StockModule::class, FacturationModule::class];
    }

    public static function droits(): array
    {
        return [
            'DELIVRANCES' => [
                'libelle' => 'Délivrance des ordonnances', 'clinique' => true,
                'actions' => ['READ' => 'Consulter', 'VALIDATE' => 'Délivrer', 'DELETE' => 'Annuler une délivrance', 'EXPORT' => 'Exporter en Excel'],
                'roles' => ['Directeur médical' => 'READ EXPORT', 'Pharmacien' => 'READ VALIDATE DELETE EXPORT'],
            ],
        ];
    }

    public static function menu(): array
    {
        return [[
            'section' => 'pharmacy', 'nom' => 'dispensing', 'route' => 'delivrances.index', 'icone' => 'PackageCheck', 'ordre' => 250,
        ]];
    }

    protected function demarrer(): void
    {
        Extensions::ajouter('statistiques', 'delivrances', fn () => new StatistiquesDelivrances);
        Ordonnance::resolveRelationUsing('delivrances', fn (Ordonnance $o) => $o->hasMany(Delivrance::class)->latest('id'));

        // Dès qu'un médicament est sorti du stock, l'ordonnance et la facture ne changent plus seules.
        Extensions::ajouter('ordonnance.verrou', 'pharmacie', fn (Ordonnance $o) => Delivrance::where('ordonnance_id', $o->id)->whereNull('annulee_le')->exists()
            ? 'Des médicaments de cette ordonnance sont déjà délivrés. Faites une nouvelle ordonnance.' : null);
        Extensions::ajouter('facture.verrou', 'pharmacie', fn (Facture $f) => Delivrance::where('facture_id', $f->id)->whereNull('annulee_le')->exists()
            ? 'Cette facture vient de la pharmacie : annulez la délivrance pour remettre les médicaments en stock.' : null);
        // Une étiquette par médicament délivré, à coller sur la boîte ou le sachet.
        Extensions::ajouter('etiquettes', 'medicament', fn () => [
            'titre' => 'Médicament délivré', 'module' => 'Pharmacie', 'droit' => 'DELIVRANCES:READ', 'largeur' => 70, 'hauteur' => 38,
            'champs' => ['medicament' => 'Médicament', 'dose' => 'Dose', 'frequence' => 'Fréquence', 'duree' => 'Durée', 'quantite' => 'Quantité', 'lot' => 'Lot', 'peremption' => 'Péremption', 'nom' => 'Patient', 'num_dossier' => 'N° de dossier', 'date' => 'Date', 'ordonnance' => 'N° d\'ordonnance'],
            'exemple' => ['medicament' => 'Amoxicilline 500 mg', 'dose' => '1 gélule', 'frequence' => '3 fois par jour', 'duree' => '7 jours', 'quantite' => '21', 'lot' => 'A123', 'peremption' => '06/2028', 'nom' => 'KABONGO Marie', 'num_dossier' => 'P-2026-00012', 'date' => '28/12/2026', 'ordonnance' => 'ORD-2026-00044'],
            'elements' => [Etiquette::texte('{nom}  {num_dossier}', 2, 2, 66, 4, 8), Etiquette::texte('{medicament}', 2, 7, 66, 5.5, 12, true), Etiquette::texte('{dose}, {frequence}', 2, 13.5, 66, 10, 11, true), Etiquette::texte('Pendant {duree}', 2, 24, 40, 4.5, 9),
                Etiquette::texte('Quantité {quantite}', 42, 24, 26, 4.5, 9, false, 'droite'), Etiquette::texte('Lot {lot}, périme {peremption}', 2, 29.5, 42, 3.5, 6.5), Etiquette::texte('{date}', 44, 29.5, 24, 3.5, 6.5, false, 'droite'), Etiquette::texte('Tenir hors de portée des enfants', 2, 33.5, 66, 3.5, 6.5)],
            'donnees' => function (int $id) {
                $d = Delivrance::with('ordonnance.patient', 'ordonnance.lignes', 'mouvements.lot.produit')->findOrFail($id);
                $lignes = $d->ordonnance->lignes->keyBy('id');

                return $d->mouvements->where('quantite', '<', 0)->map(fn ($m) => [
                    'medicament' => ($l = $lignes->get($m->ordonnance_ligne_id))?->medicament ?? $m->lot?->produit?->designation_prod, 'dose' => $l?->dose, 'frequence' => $l?->frequence, 'duree' => $l?->duree, 'quantite' => abs($m->quantite),
                    'lot' => $m->lot?->numero_lot, 'peremption' => $m->lot?->date_peremption?->format('m/Y'), 'nom' => $d->ordonnance->patient?->nom_pat ?? $d->ordonnance->nom_malade, 'num_dossier' => $d->ordonnance->patient?->num_dossier,
                    'date' => $d->created_at->format('d/m/Y'), 'ordonnance' => $d->ordonnance->num_ordonnance,
                ])->values()->all();
            },
        ]);
    }
}
