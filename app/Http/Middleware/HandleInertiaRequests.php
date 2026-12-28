<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     */
    public function share(Request $request): array
    {
        $user = $request->user();
        $proprietaite = $user?->proprietaite;

        return [
            ...parent::share($request),

            'auth' => [
                'user' => $user ? [
                    'id'            => $user->id,
                    'name'          => $user->name,
                    'email'         => $user->email,
                    'avatar_url'    => $user->avatar_url,
                    'roles'         => $user->getRoleNames(),
                    'roles_libelles' => $user->roles->map(fn ($r) => $r->libelle ?? $r->name),
                    'droits'        => app(\App\Droits\Droits::class)->pour($user),
                    'is_super_admin'=> $user->hasRole('SuperAdmin'),
                    'two_factor_enabled' => $user->hasEnabledTwoFactorAuthentication(),
                    'proprietaite'  => $proprietaite ? [
                        'id'        => $proprietaite->id,
                        'nom_firme' => $proprietaite->nom_firme,
                        'logo_url'  => $proprietaite->logo_url,
                        'logo'      => $proprietaite->logo,
                        'telephone' => $proprietaite->telephone,
                        'adresse'   => $proprietaite->adresse,
                    ] : null,
                ] : null,
                'tenant' => [
                    'selected_id' => session('selected_hospital_id'),
                    'hospitals' => ($user && $user->hasRole('SuperAdmin')) 
                        ? \App\Models\Proprietaite::with('latestLicense')->select('id', 'nom_firme', 'logo')->get()->map(function($h) {
                            return [
                                'id' => $h->id,
                                'nom_firme' => $h->nom_firme,
                                'logo_url' => $h->logo_url,
                                'status' => $h->latestLicense ? $h->latestLicense->status : 'none',
                            ];
                        }) 
                        : [],
                ]
            ],

            'show_tenant_modal' => $request->session()->get('show_tenant_modal', false),

            // Évalué au rendu : CheckLicense s'exécute après ce middleware.
            'licenseInfo' => fn () => $request->attributes->get('licenseInfo', [
                'has_license'   => true,
                'limit_reached' => false,
                'used'          => 0,
                'limit'         => 0,
            ]),

            'menu' => fn () => $request->user() ? \App\Modules\Registre::menu($request->user()) : [],

            'flash' => [
                'success' => $request->session()->get('success'),
                'error'   => $request->session()->get('error'),
                'warning' => $request->session()->get('warning'),
                'info'    => $request->session()->get('info'),
                'identifiants' => $request->session()->get('identifiants'),
            ],
        ];
    }
}
