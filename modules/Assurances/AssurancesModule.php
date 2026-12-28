<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Assurances;

use App\Modules\Extensions;
use App\Modules\Module;
use Modules\Assurances\Models\PriseEnCharge;
use Modules\Assurances\Models\Rejet;
use Modules\Assurances\Models\Transmission;
use Modules\Assurances\Models\VerificationDroits;
use Modules\Facturation\FacturationModule;
use Modules\Facturation\Models\Couverture;
use Modules\Facturation\Models\ReleveEntreprise;
use Modules\Patients\Models\Patient;

class AssurancesModule extends Module
{
    public static function description(): string
    {
        return 'Tiers payant : vérification des droits, accords préalables, transmission des relevés aux payeurs, rejets et suivi des remboursements.';
    }

    public static function dependances(): array
    {
        return [FacturationModule::class];
    }

    public static function droits(): array
    {
        return [
            'PRISES_EN_CHARGE' => [
                'libelle' => 'Accords préalables des assurances',
                'actions' => ['READ' => 'Consulter', 'CREATE' => 'Demander', 'VALIDATE' => 'Enregistrer la réponse', 'DELETE' => 'Supprimer'],
                'roles' => ['Directeur médical' => 'READ', 'Réceptionniste' => 'READ CREATE', 'Comptable' => 'READ CREATE VALIDATE DELETE'],
            ],
            'TRANSMISSIONS' => [
                'libelle' => 'Envois aux assurances et remboursements',
                'actions' => ['READ' => 'Consulter', 'CREATE' => 'Transmettre un relevé', 'UPDATE' => 'Enregistrer un retour ou un rejet', 'CONFIGURE' => 'Régler la connexion d\'un payeur'],
                'roles' => ['Directeur médical' => 'READ', 'Comptable' => 'READ CREATE UPDATE'],
            ],
        ];
    }

    public static function menu(): array
    {
        return [['section' => 'administration', 'nom' => 'insurance', 'route' => 'assurances.index', 'icone' => 'Umbrella', 'couleur' => 'text-blue-500', 'ordre' => 345]];
    }

    protected function demarrer(): void
    {
        // Des droits fermés : la couverture ne paie plus les prochaines factures.
        Extensions::ajouter('couverture.refusee', 'assurances', fn (Couverture $c) => VerificationDroits::where('couverture_id', $c->id)->latest('id')->value('statut') === VerificationDroits::FERMES);
        // Un relevé transmis ne se supprime plus : le payeur l'a reçu.
        Extensions::ajouter('releve.verrou', 'assurances', fn (ReleveEntreprise $r) => Transmission::where('releve_entreprise_id', $r->id)->where('statut', Transmission::ENVOYEE)->exists()
            || Rejet::where('releve_entreprise_id', $r->id)->exists() ? 'Ce relevé a déjà été transmis au payeur ou contient un rejet. Il ne se supprime plus.' : null);
        Extensions::ajouter('patient.rattachements', 'prises_en_charge', fn () => [PriseEnCharge::class, 'patient_id']);
        Extensions::ajouter('patient.dossier', 'prises_en_charge', fn (Patient $p, $user, ?int $limite = 50) => ! $user->can('PRISES_EN_CHARGE:READ') ? null : [
            'titre' => 'Accords des assurances', 'ordre' => 80, 'action' => ['texte' => 'Droits et accords', 'url' => route('assurances.patient', $p), 'entete' => true],
            'colonnes' => [['key' => 'date', 'label' => 'Demandé', 'type' => 'date'], ['key' => 'payeur', 'label' => 'Payeur'], ['key' => 'objet', 'label' => 'Objet'], ['key' => 'statut', 'label' => 'Statut']],
            'lignes' => PriseEnCharge::with('entreprise:id,nom_entrep')->where('patient_id', $p->id)->latest('id')->limit($limite)->get()->map(fn (PriseEnCharge $a) => [
                'id' => $a->id, 'date' => $a->created_at->toDateString(), 'payeur' => $a->entreprise?->nom_entrep, 'objet' => $a->objet, 'statut' => $a->statut,
            ]),
        ]);
    }
}
