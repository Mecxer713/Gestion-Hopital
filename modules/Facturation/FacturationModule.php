<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Facturation;

use Modules\Patients\Models\Entreprise;
use Modules\Facturation\Models\Tarif;
use App\Modules\Extensions;
use App\Modules\Module;
use App\Support\Devise;
use App\Support\Tenant;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Database\Eloquent\Model;
use Modules\Facturation\Http\FactureController;
use Modules\Facturation\Models\ActeFacturable;
use Modules\Facturation\Models\ComptePatient;
use Modules\Facturation\Models\Couverture;
use Modules\Facturation\Models\Facture;
use Modules\Facturation\Models\Paiement;
use Modules\Facturation\Portail\FacturePortail;
use Modules\Facturation\Services\CompteService;
use Modules\Facturation\Services\PayeurService;
use Modules\Facturation\Services\StatistiquesRecettes;
use Modules\Patients\Models\Patient;
use Modules\Patients\PatientsModule;

class FacturationModule extends Module
{

    public static function description(): string
    {
        return 'Tarifs, factures, paiements, caisse, conventions et déclaration fiscale.';
    }

    public static function dependances(): array
    {
        return [PatientsModule::class];
    }

    public static function droits(): array
    {
        return [
            'FACTURES' => [
                'libelle' => 'Factures',
                'actions' => ['READ' => 'Consulter', 'CREATE' => 'Créer', 'UPDATE' => 'Modifier', 'DELETE' => 'Annuler', 'VALIDATE' => 'Solder les prises en charge et valider', 'DISCOUNT' => 'Accorder une remise', 'EXPORT' => 'Exporter', 'PRINT' => 'Imprimer'],
                'roles' => ['SuperAdmin' => 'READ', 'Directeur médical' => 'READ', 'Réceptionniste' => 'READ PRINT', 'Comptable' => 'READ CREATE UPDATE VALIDATE DISCOUNT EXPORT PRINT'],
            ],
            'COMPTES' => [
                'libelle' => 'Compte du patient, actes à facturer',
                'actions' => ['READ' => 'Consulter', 'UPDATE' => 'Donner ou corriger un prix', 'DELETE' => 'Retirer un acte', 'EXPORT' => 'Exporter en Excel'],
                'roles' => ['Directeur médical' => 'READ', 'Réceptionniste' => 'READ', 'Comptable' => 'READ UPDATE DELETE EXPORT'],
            ],
            'PAIEMENTS' => [
                'libelle' => 'Encaissements',
                'actions' => ['CREATE' => 'Encaisser', 'DELETE' => 'Annuler un paiement', 'PRINT' => 'Imprimer un reçu'],
                'roles' => ['Comptable' => 'CREATE PRINT'],
            ],
            'AVOIRS' => [
                'libelle' => 'Avoirs et remboursements',
                'actions' => ['CREATE' => 'Faire un avoir', 'VALIDATE' => 'Rembourser'],
                'roles' => ['Comptable' => 'CREATE VALIDATE'],
            ],
            'CAISSE' => [
                'libelle' => 'Caisse',
                'actions' => ['READ' => 'Consulter', 'CREATE' => 'Ouvrir et fermer sa caisse', 'VALIDATE' => 'Voir toutes les caisses', 'RATE' => 'Fixer le taux de change', 'EXPORT' => 'Exporter en Excel'],
                'roles' => ['Comptable' => 'READ CREATE VALIDATE RATE EXPORT'],
            ],
            'TARIFS' => [
                'libelle' => 'Tarifs',
                'actions' => ['READ' => 'Consulter', 'CREATE' => 'Créer', 'UPDATE' => 'Modifier', 'DELETE' => 'Supprimer', 'EXPORT' => 'Exporter en Excel', 'IMPORT' => 'Importer depuis Excel'],
                'roles' => ['SuperAdmin' => 'READ', 'Directeur médical' => 'READ', 'Réceptionniste' => 'READ', 'Comptable' => 'READ CREATE UPDATE DELETE EXPORT IMPORT'],
            ],
            'PAYEURS' => [
                'libelle' => 'Payeurs et conventions',
                'actions' => ['READ' => 'Consulter', 'CREATE' => 'Créer', 'UPDATE' => 'Modifier', 'DELETE' => 'Supprimer', 'EXPORT' => 'Exporter en Excel', 'IMPORT' => 'Importer depuis Excel'],
                'roles' => ['SuperAdmin' => 'READ', 'Directeur médical' => 'READ', 'Réceptionniste' => 'READ', 'Comptable' => 'READ CREATE UPDATE DELETE EXPORT IMPORT'],
            ],
            'COUVERTURES' => [
                'libelle' => 'Couvertures des patients',
                'actions' => ['READ' => 'Consulter', 'CREATE' => 'Créer', 'UPDATE' => 'Modifier', 'DELETE' => 'Supprimer', 'VALIDATE' => 'Confirmer les droits'],
                'roles' => ['SuperAdmin' => 'READ', 'Directeur médical' => 'READ', 'Réceptionniste' => 'READ CREATE UPDATE', 'Comptable' => 'READ UPDATE DELETE VALIDATE'],
            ],
            'RELEVES' => [
                'libelle' => 'Relevés envoyés aux payeurs',
                'actions' => ['READ' => 'Consulter', 'CREATE' => 'Créer', 'VALIDATE' => 'Enregistrer un règlement', 'DELETE' => 'Supprimer'],
                'roles' => ['SuperAdmin' => 'READ', 'Directeur médical' => 'READ', 'Comptable' => 'READ CREATE VALIDATE DELETE'],
            ],
        ];
    }

    public static function listes(): array
    {
        return [
            'facturation.categories' => ['libelle' => 'Services et catégories de tarif', 'options' => Tarif::CATEGORIES, 'fixes' => ['Consultation', 'Hospitalisation', 'Laboratoire', 'Imagerie', 'Pharmacie', 'Soins', 'Urgences', 'Bloc opératoire', 'Autre']],
            'facturation.payeurs' => ['libelle' => 'Types de payeur', 'options' => Entreprise::TYPES, 'fixes' => ['Entreprise', 'Caisse publique', 'Programme public']],
        ];
    }

    public static function menu(): array
    {
        $entree = fn (string $nom, string $route, string $icone, int $ordre) => [
            'section' => 'billing', 'nom' => $nom, 'route' => $route, 'icone' => $icone, 'ordre' => $ordre,
        ];

        return [
            $entree('billing', 'factures.index', 'CreditCard', 300),
            $entree('accounts', 'comptes.index', 'ClipboardList', 299),
            $entree('cash', 'caisse.index', 'Wallet', 301),
            $entree('tariffs', 'tarifs.index', 'Tags', 302),
            $entree('companies', 'entreprises.index', 'Handshake', 303),
        ];
    }

    protected function demarrer(): void
    {
        Extensions::ajouter('statistiques', 'recettes', fn () => new StatistiquesRecettes);
        Extensions::ajouter('acte.realise', 'compte', fn (Model $source, int $patient, array $cles, string $libelle, string $categorie, float $quantite) => app(CompteService::class)
            ->ajouter($source, $patient, $cles, $libelle, $categorie, $quantite));
        Extensions::ajouter('acte.annule', 'compte', function (Model $source) {
            app(CompteService::class)->annuler($source);
        });
        Extensions::ajouter('patient.rattachements', 'comptes', fn () => [ComptePatient::class, 'patient_id']);
        Extensions::ajouter('patient.rattachements', 'actes', fn () => [ActeFacturable::class, 'patient_id']);
        Extensions::ajouter('patient.dossier', 'compte', fn (Patient $p, $user, ?int $limite = 50) => ! $user->can('COMPTES:READ') ? null : [
            'titre' => 'Compte', 'ordre' => 59, 'action' => ['texte' => 'Ouvrir le compte', 'url' => route('comptes.show', $p), 'entete' => true],
            'colonnes' => [['key' => 'date', 'label' => 'Date', 'type' => 'dateHeure'], ['key' => 'libelle', 'label' => 'Acte'], ['key' => 'montant', 'label' => 'Montant', 'type' => 'montant', 'droite' => true], ['key' => 'statut', 'label' => 'Statut']],
            'lignes' => ActeFacturable::where('patient_id', $p->id)->latest('realise_le')->limit($limite)->get()->map(fn (ActeFacturable $a) => [
                'id' => $a->id, 'date' => $a->realise_le->format('Y-m-d H:i'), 'libelle' => $a->libelle, 'montant' => $a->prix === null ? null : $a->quantite * $a->prix, 'devise' => $a->devise, 'statut' => $a->statut,
            ]),
        ]);
        Extensions::ajouter('portail', 'facture', fn () => app(FacturePortail::class));
        // Sommes du mois par devise.
        Extensions::ajouter('rapport.recettes', 'facturation', fn ($debut, $fin) => [
            'facture' => Facture::where('statut', '!=', Facture::ANNULEE)->whereBetween('date_facture', [$debut->toDateString(), $fin->toDateString()])->groupBy('devise')
                ->selectRaw('devise, sum(montant_total) as total')->toBase()->pluck('total', 'devise')->map(fn ($t) => (float) $t)->all(),
            'encaisse' => Paiement::valides()->whereBetween('recu_le', [$debut, $fin])->groupBy('devise_recue')
                ->selectRaw('devise_recue, sum(montant_recu) as total')->toBase()->pluck('total', 'devise_recue')->map(fn ($t) => (float) $t)->all(),
        ]);

        $this->callAfterResolving(Schedule::class, fn (Schedule $schedule) => $schedule->command('factures:declarer')->hourly()->withoutOverlapping());

        Patient::resolveRelationUsing('factures', fn (Patient $p) => $p->hasMany(Facture::class));
        Extensions::ajouter('patient.rattachements', 'factures', fn () => [Facture::class, 'patient_id']);
        Extensions::ajouter('patient.rattachements', 'couvertures', fn () => [Couverture::class, 'patient_id']);
        Extensions::ajouter('patient.resume', 'payeurs', fn (Patient $p) => ['payeurs' => app(PayeurService::class)->pour($p)]);
        Extensions::ajouter('patient.dossier', 'couvertures', fn (Patient $p, $user, ?int $limite = 50) => ! $user->can('COUVERTURES:READ') ? null : [
            'titre' => 'Couvertures', 'ordre' => 65, 'action' => ['texte' => 'Gérer les couvertures', 'url' => route('couvertures.index', $p)],
            'colonnes' => [['key' => 'payeur', 'label' => 'Payeur'], ['key' => 'num_affilie', 'label' => 'N° d\'affilié'], ['key' => 'taux', 'label' => 'Taux'], ['key' => 'fin', 'label' => 'Valable jusqu\'au', 'type' => 'date', 'vide' => 'Sans limite']],
            'lignes' => Couverture::with('entreprise')->where('patient_id', $p->id)->orderBy('ordre')->get()->map(fn (Couverture $c) => [
                'id' => $c->id, 'payeur' => $c->entreprise->nom_entrep, 'num_affilie' => $c->num_affilie, 'taux' => ($c->taux ?? $c->entreprise->taux_prise_en_charge) . ' %', 'fin' => $c->fin?->toDateString(),
            ]),
        ]);
        Extensions::ajouter('patient.documents', 'facture', fn () => [Facture::class, 'num_facture', 'nom_patient', 'date_facture']);
        Extensions::ajouter('patient.dossier', 'factures', fn (Patient $p, $user, ?int $limite = 50) => ! $user->can('FACTURES:READ') ? null : [
            'titre' => 'Factures', 'ordre' => 60, 'action' => ['texte' => 'Facturer', 'url' => route('factures.create', ['patient' => $p->id]), 'principale' => true, 'entete' => true],
            'colonnes' => [['key' => 'date', 'label' => 'Date', 'type' => 'date'], ['key' => 'lien', 'label' => 'Numéro', 'type' => 'lien'], ['key' => 'motif', 'label' => 'Motif'], ['key' => 'montant', 'label' => 'Montant', 'type' => 'montant', 'droite' => true], ['key' => 'statut', 'label' => 'Statut', 'type' => 'statut']],
            'lignes' => $p->factures()->latest('date_facture')->limit($limite)->get()->map(fn ($f) => [
                'id' => $f->id, 'date' => $f->date_facture, 'motif' => $f->motif, 'montant' => $f->montant_total, 'devise' => $f->devise, 'statut' => $f->statut,
                'lien' => ['texte' => $f->num_facture, 'url' => route('factures.show', $f)],
            ]),
        ]);

        Extensions::ajouter('tableau', 'facturation', function (array $mois, $user) {
            if (! $user->can('FACTURES:READ')) {
                return null;
            }
            $devise = Devise::parDefaut(Tenant::current());

            return [
                // Un total par devise : additionner des USD et des CDF n'a pas de sens.
                'stats' => ['devise' => $devise, 'revenus' => Paiement::valides()->groupBy('devise_recue')->selectRaw('devise_recue as devise, sum(montant_recu) as total')
                    ->toBase()->pluck('total', 'devise')->map(fn ($total) => (float) $total)->all()],
                'recent_factures' => Facture::latest()->take(5)->get(),
                'chart_data' => ['revenus' => Paiement::valides()->where('devise_recue', $devise)->where('recu_le', '>=', $mois[0] . '-01')->get(['id', 'recu_le', 'montant_recu'])
                    ->groupBy(fn (Paiement $p) => $p->recu_le->format('Y-m'))->map(fn ($lot) => (float) $lot->sum('montant_recu'))->all()],
            ];
        });
        Extensions::ajouter('documents', 'facture', fn () => ['titre' => 'Facture et reçu', 'module' => 'Facturation', 'droit' => 'FACTURES:PRINT', 'url' => fn (int $id) => route('factures.pdf', $id),
            'pdf' => fn (int $id) => app(FactureController::class)->generatePdf(Facture::findOrFail($id))]);
    }
}
