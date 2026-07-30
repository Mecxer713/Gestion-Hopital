<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class RequireTenantForSuperAdmin
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        // Si l'utilisateur est connecté et est un Super Administrateur
        if ($user && $user->hasRole('SuperAdmin')) {
            // Liste des routes globales accessibles sans contexte
            $exemptedRoutes = [
                'dashboard',
                'platform.tenant.switch',
                'logout',
                'profile.edit',
                'profile.update',
                'profile.avatar.destroy',
                'platform.hospitals.index',
                'platform.hospitals.license',
                'platform.users.index',
                'platform.users.role',
                'platform.licenses.index',
                'platform.licenses.store',
                'platform.licenses.revoke',
                'platform.licenses.renew',
                'audit-logs.index',
            ];

            $routeName = $request->route() ? $request->route()->getName() : '';

            // S'il essaie d'accéder à un module métier sans hôpital sélectionné
            if (!session()->has('selected_hospital_id') && !in_array($routeName, $exemptedRoutes)) {
                if ($request->expectsJson() || $request->wantsJson()) {
                    return response()->json([
                        'error' => 'Veuillez sélectionner un hôpital.',
                        'notifications' => [],
                        'count' => 0
                    ], 403);
                }
                // Rediriger vers le dashboard avec une demande d'affichage du modal
                return redirect()->route('dashboard')->with('show_tenant_modal', true);
            }
        }

        return $next($request);
    }
}
