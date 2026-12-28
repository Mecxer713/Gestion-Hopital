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
use Modules\Confidentialite\Http\Middleware\TracerAcces;
use Modules\Confidentialite\Models\AccesDossier;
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

    public static function menu(): array
    {
        return [[
            'section' => 'system', 'nom' => 'access_log', 'route' => 'confidentialite.index', 'icone' => 'FileHeart', 'couleur' => 'text-primary-500',
            'roles' => ['SuperAdmin', 'Admin'], 'ordre' => 406,
        ]];
    }

    protected function demarrer(): void
    {
        // Patients dont le dernier choix pour cet usage est un refus.
        Extensions::ajouter('patients.refus', 'consentements', fn (string $objet) => Consentement::query()->select('patient_id')->where(['objet' => $objet, 'accorde' => false])
            ->whereIn('id', Consentement::query()->where('objet', $objet)->groupBy('patient_id')->selectRaw('max(id)')));

        Route::pushMiddlewareToGroup('web', TracerAcces::class);

        // Pour les accès sans page : API, transfert, lien envoyé au patient.
        Extensions::ajouter('acces.tracer', 'journal', fn (Patient $p, string $action, string $objet, string $acteur, ?User $user = null) => app(JournalAcces::class)
            ->noter($p, $action, $objet, $acteur, $user, request()->ip()));
        Extensions::ajouter('patient.consentement', 'consentements', fn (Patient $p, string $objet) => Consentement::where(['patient_id' => $p->id, 'objet' => $objet])->latest('id')->first()?->accorde);
        Extensions::ajouter('patient.rattachements', 'consentements', fn () => [Consentement::class, 'patient_id']);
        Extensions::ajouter('patient.rattachements', 'acces', fn () => [AccesDossier::class, 'patient_id']);
        Extensions::ajouter('patient.dossier', 'consentements', fn (Patient $p, $user, ?int $limite = 50) => ! $user->hasAnyRole(['SuperAdmin', 'Admin', 'Médecin', 'Infirmier', 'Réceptionniste']) ? null : [
            'titre' => 'Consentements', 'ordre' => 95, 'action' => ['texte' => 'Consentements, accès et copie du dossier', 'url' => route('confidentialite.show', $p)],
            'colonnes' => [['key' => 'date', 'label' => 'Date', 'type' => 'dateHeure'], ['key' => 'objet', 'label' => 'Objet'], ['key' => 'choix', 'label' => 'Choix'], ['key' => 'mode', 'label' => 'Recueil']],
            'lignes' => Consentement::where('patient_id', $p->id)->latest('id')->limit($limite)->get()->map(fn (Consentement $c) => [
                'id' => $c->id, 'date' => $c->created_at->format('Y-m-d H:i'), 'objet' => Consentement::OBJETS[$c->objet] ?? $c->objet, 'choix' => $c->accorde ? 'Accepté' : 'Refusé', 'mode' => $c->mode,
            ]),
        ]);
    }
}
