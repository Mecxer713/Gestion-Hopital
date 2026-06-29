<?php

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
                    'proprietaite'  => $proprietaite ? [
                        'id'        => $proprietaite->id,
                        'nom_firme' => $proprietaite->nom_firme,
                        'logo_url'  => $proprietaite->logo_url,
                        'logo'      => $proprietaite->logo,
                        'telephone' => $proprietaite->telephone,
                        'adresse'   => $proprietaite->adresse,
                    ] : null,
                ] : null,
            ],

            'licenseInfo' => $request->attributes->get('licenseInfo', [
                'has_license'   => true,
                'limit_reached' => false,
                'used'          => 0,
                'limit'         => 0,
            ]),

            'flash' => [
                'success' => $request->session()->get('success'),
                'error'   => $request->session()->get('error'),
                'warning' => $request->session()->get('warning'),
                'info'    => $request->session()->get('info'),
            ],
        ];
    }
}
