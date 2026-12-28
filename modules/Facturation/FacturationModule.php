<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Facturation;

use App\Modules\Extensions;
use App\Modules\Module;
use App\Support\Devise;
use App\Support\Tenant;
use Modules\Facturation\Models\Facture;
use Modules\Facturation\Models\Paiement;
use Modules\Patients\Models\Patient;
use Modules\Patients\PatientsModule;

class FacturationModule extends Module
{
    private const GUICHET = ['SuperAdmin', 'Admin', 'Comptable', 'Réceptionniste'];

    private const COMPTABILITE = ['SuperAdmin', 'Admin', 'Comptable'];

    public static function description(): string
    {
        return 'Tarifs, factures, paiements, caisse, conventions et déclaration fiscale.';
    }

    public static function dependances(): array
    {
        return [PatientsModule::class];
    }

    public static function menu(): array
    {
        $entree = fn (string $nom, string $route, string $icone, array $roles, int $ordre) => [
            'section' => 'administration', 'nom' => $nom, 'route' => $route, 'icone' => $icone, 'couleur' => 'text-amber-500', 'roles' => $roles, 'ordre' => $ordre,
        ];

        return [
            $entree('billing', 'factures.index', 'CreditCard', self::GUICHET, 300),
            $entree('cash', 'caisse.index', 'Wallet', self::GUICHET, 301),
            $entree('tariffs', 'tarifs.index', 'Tags', self::COMPTABILITE, 302),
            $entree('companies', 'entreprises.index', 'Handshake', self::COMPTABILITE, 303),
        ];
    }

    protected function demarrer(): void
    {
        Patient::resolveRelationUsing('factures', fn (Patient $p) => $p->hasMany(Facture::class));
        Extensions::ajouter('patient.rattachements', 'factures', fn () => [Facture::class, 'patient_id']);
        Extensions::ajouter('patient.documents', 'facture', fn () => [Facture::class, 'num_facture', 'nom_patient', 'date_facture']);
        Extensions::ajouter('patient.dossier', 'factures', fn (Patient $p, $user) => ! $user->gereFinances() ? null : [
            'titre' => 'Factures', 'ordre' => 60, 'action' => ['texte' => 'Facturer', 'url' => route('factures.create', ['patient' => $p->id]), 'principale' => true],
            'colonnes' => [['key' => 'date', 'label' => 'Date', 'type' => 'date'], ['key' => 'lien', 'label' => 'Numéro', 'type' => 'lien'], ['key' => 'motif', 'label' => 'Motif'], ['key' => 'montant', 'label' => 'Montant', 'type' => 'montant', 'droite' => true], ['key' => 'statut', 'label' => 'Statut', 'type' => 'statut']],
            'lignes' => $p->factures()->latest('date_facture')->limit(50)->get()->map(fn ($f) => [
                'id' => $f->id, 'date' => $f->date_facture, 'motif' => $f->motif, 'montant' => $f->montant_total, 'devise' => $f->devise, 'statut' => $f->statut,
                'lien' => ['texte' => $f->num_facture, 'url' => route('factures.show', $f)],
            ]),
        ]);

        Extensions::ajouter('tableau', 'facturation', function (array $mois) {
            $devise = Devise::parDefaut(Tenant::current());

            return [
                // Un total par devise : additionner des USD et des CDF n'a pas de sens.
                'stats' => ['devise' => $devise, 'revenus' => Paiement::valides()->groupBy('devise')->selectRaw('devise, sum(montant) as total')
                    ->toBase()->pluck('total', 'devise')->map(fn ($total) => (float) $total)->all()],
                'recent_factures' => Facture::latest()->take(5)->get(),
                'chart_data' => ['revenus' => Paiement::valides()->where('devise', $devise)->where('recu_le', '>=', $mois[0] . '-01')->get(['id', 'recu_le', 'montant'])
                    ->groupBy(fn (Paiement $p) => $p->recu_le->format('Y-m'))->map(fn ($lot) => (float) $lot->sum('montant'))->all()],
            ];
        });
    }
}
