<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Confidentialite;

use App\Models\User;
use App\Modules\Extensions;
use App\Modules\Module;
use Illuminate\Support\Facades\Route;
use Modules\Confidentialite\Http\Middleware\LimiterAuService;
use Modules\Confidentialite\Http\Middleware\TracerAcces;
use Modules\Confidentialite\Models\AccesDossier;
use Modules\Confidentialite\Models\AccesUrgence;
use Modules\Confidentialite\Models\Consentement;
use Modules\Confidentialite\Services\JournalAcces;
use Modules\Patients\Models\Patient;
use Modules\Patients\PatientsModule;

class ConfidentialiteModule extends Module
{
    public static function description(): string
    {
        return 'Journal des accès aux dossiers, consentements du patient et copie de son dossier.';
    }

    public static function dependances(): array
    {
        return [PatientsModule::class];
    }

    public static function droits(): array
    {
        return [
            'ACCES' => [
                'libelle' => 'Journal des accès aux dossiers',
                'actions' => ['READ' => 'Consulter', 'EXPORT' => 'Exporter en Excel'],
                'roles' => ['SuperAdmin' => 'READ', 'Directeur médical' => 'READ EXPORT'],
            ],
            'CONSENTEMENTS' => [
                'libelle' => 'Consentements du patient',
                'actions' => ['READ' => 'Consulter', 'CREATE' => 'Créer'],
                'roles' => ['Directeur médical' => 'READ', 'Médecin' => 'READ CREATE', 'Infirmier' => 'READ CREATE', 'Réceptionniste' => 'READ CREATE'],
            ],
            'COPIE_DOSSIER' => [
                'libelle' => 'Copie complète du dossier', 'clinique' => true,
                'actions' => ['EXPORT' => 'Exporter'],
                'roles' => ['Médecin' => 'EXPORT'],
            ],
            'BRIS_DE_GLACE' => [
                'libelle' => 'Accès d\'urgence hors de son service', 'clinique' => true, 'sauf_admin' => 'CREATE',
                'actions' => ['CREATE' => 'Ouvrir un accès d\'urgence', 'READ' => 'Contrôler les accès d\'urgence', 'EXPORT' => 'Exporter en Excel'],
                'roles' => ['Directeur médical' => 'READ EXPORT', 'Médecin' => 'CREATE', 'Infirmier' => 'CREATE'],
            ],
        ];
    }

    public static function listes(): array
    {
        return [
            'confidentialite.modes' => ['libelle' => 'Façons de donner son accord', 'options' => Consentement::MODES],
        ];
    }

    public static function menu(): array
    {
        return [
            ['section' => 'system', 'nom' => 'access_log', 'route' => 'confidentialite.index', 'icone' => 'FileHeart', 'ordre' => 406],
            ['section' => 'system', 'nom' => 'emergency_access', 'route' => 'acces-urgence.index', 'icone' => 'Siren', 'ordre' => 407],
        ];
    }

    protected function demarrer(): void
    {
        // Patients dont le dernier choix pour cet usage est un refus.
        Extensions::ajouter('patients.refus', 'consentements', fn (string $objet) => Consentement::query()->select('patient_id')->where(['objet' => $objet, 'accorde' => false])
            ->whereIn('id', Consentement::query()->where('objet', $objet)->groupBy('patient_id')->selectRaw('max(id)')));

        Route::pushMiddlewareToGroup('web', LimiterAuService::class);
        Route::pushMiddlewareToGroup('web', TracerAcces::class);

        // Pour les accès sans page : API, transfert, lien envoyé au patient.
        Extensions::ajouter('acces.tracer', 'journal', fn (Patient $p, string $action, string $objet, string $acteur, ?User $user = null) => app(JournalAcces::class)
            ->noter($p, $action, $objet, $acteur, $user, request()->ip()));
        Extensions::ajouter('patient.consentement', 'consentements', fn (Patient $p, string $objet) => Consentement::where(['patient_id' => $p->id, 'objet' => $objet])->latest('id')->first()?->accorde);
        Extensions::ajouter('patient.rattachements', 'consentements', fn () => [Consentement::class, 'patient_id']);
        Extensions::ajouter('patient.rattachements', 'acces-urgence', fn () => [AccesUrgence::class, 'patient_id']);
        Extensions::ajouter('patient.rattachements', 'acces', fn () => [AccesDossier::class, 'patient_id']);
        Extensions::ajouter('patient.dossier', 'consentements', fn (Patient $p, $user, ?int $limite = 50) => ! $user->can('CONSENTEMENTS:READ') ? null : [
            'titre' => 'Consentements', 'ordre' => 95, 'action' => ['texte' => 'Consentements, accès et copie du dossier', 'url' => route('confidentialite.show', $p)],
            'colonnes' => [['key' => 'date', 'label' => 'Date', 'type' => 'dateHeure'], ['key' => 'objet', 'label' => 'Objet'], ['key' => 'choix', 'label' => 'Choix'], ['key' => 'mode', 'label' => 'Recueil']],
            'lignes' => Consentement::where('patient_id', $p->id)->latest('id')->limit($limite)->get()->map(fn (Consentement $c) => [
                'id' => $c->id, 'date' => $c->created_at->format('Y-m-d H:i'), 'objet' => Consentement::OBJETS[$c->objet] ?? $c->objet, 'choix' => $c->accorde ? 'Accepté' : 'Refusé', 'mode' => $c->mode,
            ]),
        ]);
    }
}
