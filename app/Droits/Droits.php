<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */


namespace App\Droits;

use App\Models\User;
use App\Modules\Registre;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Routing\Route as RouteHttp;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Throwable;

/**
 * Droits au format RESSOURCE:ACTION. Chaque module déclare les siens dans droits(), avec les
 * rôles qui les reçoivent au départ. Un hôpital ajoute ou retire ensuite des droits, par rôle
 * ou pour une seule personne (table droits_accordes).
 */
class Droits
{
    public const FORMAT = '/^[A-Z_]+:[A-Z_]+$/';

    /** Rôles livrés avec le logiciel. */
    public const ROLES = [
        'SuperAdmin' => 'Administrateur de la plateforme : hôpitaux, licences, comptes. Aucun accès aux dossiers médicaux.',
        'Admin' => 'Administrateur de l\'hôpital : comptes, rôles, réglages.',
        'Directeur médical' => 'Supervision clinique, statistiques, plannings médicaux.',
        'Médecin' => 'Consultation, diagnostic, prescription, actes chirurgicaux.',
        'Infirmier' => 'Constantes, soins, administration des médicaments, lits.',
        'Réceptionniste' => 'Accueil, rendez-vous, admissions, sorties, couvertures.',
        'Comptable' => 'Factures, caisse, encaissements, tiers payant.',
        'Pharmacien' => 'Stock de médicaments et délivrance des ordonnances.',
        'Technicien de laboratoire' => 'Prélèvements, analyses et résultats.',
        'Radiologue' => 'Examens d\'imagerie et comptes rendus.',
        'Responsable RH' => 'Personnel, gardes, congés, consommables et équipements.',
    ];

    /** Un administrateur qui les perdrait ne pourrait plus se les rendre. */
    private const GARDES_ADMIN = ['ROLES:READ', 'ROLES:CREATE', 'ROLES:UPDATE', 'ROLES:DELETE', 'UTILISATEURS:READ', 'UTILISATEURS:UPDATE'];

    private ?array $catalogue = null;

    /** @var array<int, array<int, object>> */
    private array $ajustements = [];

    /**
     * Ressources de tous les modules actifs : libellé, nature et rôles de départ de chaque action.
     *
     * @return array<string, array{libelle: string, module: string, clinique: bool, plateforme: bool, actions: array<string, array{libelle: string, roles: array<int, string>}>}>
     */
    public function catalogue(): array
    {
        if ($this->catalogue !== null) {
            return $this->catalogue;
        }
        $this->catalogue = [];
        foreach (Registre::actifs() as $module) {
            foreach ($module::droits() as $code => $r) {
                $reserve = explode(' ', $r['sauf_admin'] ?? '');
                $actions = [];
                foreach ($r['actions'] as $action => $libelle) {
                    $roles = array_keys(array_filter($r['roles'] ?? [], fn (string $a) => in_array($action, explode(' ', $a), true)));
                    if (empty($r['plateforme']) && ! in_array($action, $reserve, true)) {
                        $roles[] = 'Admin';
                    }
                    $actions[$action] = ['libelle' => $libelle, 'roles' => $roles];
                }
                $this->catalogue[$code] = [
                    'libelle' => $r['libelle'], 'module' => $module::nom(),
                    'clinique' => $r['clinique'] ?? false, 'plateforme' => $r['plateforme'] ?? false, 'actions' => $actions,
                ];
            }
        }

        return $this->catalogue;
    }

    /** @return array<int, string> */
    public function codes(): array
    {
        return collect($this->catalogue())->flatMap(fn (array $r, string $code) => array_map(fn (string $a) => "{$code}:{$a}", array_keys($r['actions'])))->values()->all();
    }

    /** Droits de départ d'un rôle livré avec le logiciel. */
    public function deDepart(string $role): array
    {
        $codes = [];
        foreach ($this->catalogue() as $code => $r) {
            foreach ($r['actions'] as $action => $a) {
                if (in_array($role, $a['roles'], true)) {
                    $codes[] = "{$code}:{$action}";
                }
            }
        }

        return $codes;
    }

    /** Droits d'un rôle dans un hôpital, après ses réglages. */
    public function duRole(object $role, ?int $hopital): array
    {
        // Un rôle créé par un hôpital n'existe pas ailleurs.
        if ($role->proprietaite_id && (int) $role->proprietaite_id !== $hopital) {
            return [];
        }
        $depart = $role->proprietaite_id ? [] : $this->deDepart($role->name);

        // La plateforme garde ses droits : ils ne dépendent d'aucun hôpital.
        return $role->name === 'SuperAdmin' ? $depart
            : $this->ajuster($depart, array_filter($this->ajustements($hopital), fn ($a) => $a->role_id === $role->id), $role->name === 'Admin');
    }

    /** @return array<int, string> */
    public function pour(User $user): array
    {
        $roles = $user->roles;
        if ($roles->contains('name', 'SuperAdmin')) {
            return $this->deDepart('SuperAdmin');
        }
        $hopital = $user->proprietaite_id ? (int) $user->proprietaite_id : null;
        $codes = array_unique(array_merge([], ...$roles->map(fn ($r) => $this->duRole($r, $hopital))->all()));

        return $this->ajuster($codes, array_filter($this->ajustements($hopital), fn ($a) => $a->user_id === $user->id), $roles->contains('name', 'Admin'));
    }

    public function a(User $user, string $code): bool
    {
        return in_array($code, $this->pour($user), true);
    }

    /** Vrai si cette personne peut ouvrir cette adresse. Sert à ne pas proposer un lien interdit. */
    public function ouvre(User $user, ?string $url): bool
    {
        if (! $url) {
            return false;
        }
        try {
            $route = Route::getRoutes()->match(Request::create($url));
        } catch (Throwable) {
            return true; // adresse d'un autre site
        }

        return $this->permet($user, $route);
    }

    public function ouvreRoute(User $user, string $nom): bool
    {
        $route = Route::getRoutes()->getByName($nom);

        return $route !== null && $this->permet($user, $route);
    }

    private function permet(User $user, RouteHttp $route): bool
    {
        foreach ($route->gatherMiddleware() as $m) {
            if (is_string($m) && str_starts_with($m, 'can:') && ! $this->a($user, substr($m, 4))) {
                return false;
            }
        }

        return true;
    }

    /** Droits qu'un hôpital peut régler : ceux de la plateforme n'en font pas partie. */
    public function reglables(): array
    {
        return array_filter($this->catalogue(), fn (array $r) => ! $r['plateforme']);
    }

    /** Remplace les réglages d'un rôle ou d'une personne par la différence avec ses droits de départ. */
    public function regler(int $hopital, array $cible, array $depart, array $voulus): void
    {
        $permis = collect($this->reglables())->flatMap(fn ($r, $code) => array_map(fn ($a) => "{$code}:{$a}", array_keys($r['actions'])))->all();
        $lignes = [];
        foreach ($permis as $code) {
            $avant = in_array($code, $depart, true);
            if ($avant !== in_array($code, $voulus, true)) {
                $lignes[] = ['proprietaite_id' => $hopital, 'role_id' => null, 'user_id' => null, ...$cible, 'droit' => $code, 'accorde' => ! $avant, 'created_at' => now(), 'updated_at' => now()];
            }
        }
        DB::transaction(function () use ($hopital, $cible, $lignes, $permis) {
            // Les réglages d'un module arrêté restent : ils reviennent avec lui.
            DB::table('droits_accordes')->where('proprietaite_id', $hopital)->where($cible)->whereIn('droit', $permis)->delete();
            DB::table('droits_accordes')->insert($lignes);
        });
        $this->oublier();
    }

    public function oublier(): void
    {
        $this->ajustements = [];
    }

    /** Personnes d'un hôpital qui ont ce droit, pour les prévenir. */
    public function personnes(string $code, ?int $hopital = null)
    {
        return User::with('roles')->where('proprietaite_id', $hopital ?? Tenant::id())->get()->filter(fn (User $u) => $this->a($u, $code))->values();
    }

    private function ajuster(array $codes, array $ajustements, bool $admin): array
    {
        foreach ($ajustements as $a) {
            $codes = $a->accorde ? [...$codes, $a->droit] : array_diff($codes, [$a->droit]);
        }

        return array_values(array_unique($admin ? [...$codes, ...self::GARDES_ADMIN] : $codes));
    }

    private function ajustements(?int $hopital): array
    {
        return $hopital === null ? [] : $this->ajustements[$hopital] ??= DB::table('droits_accordes')->where('proprietaite_id', $hopital)
            ->get(['role_id', 'user_id', 'droit', 'accorde'])->all();
    }
}
