<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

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
            $exempted = $request->routeIs(
                'dashboard',
                'logout',
                'profile.*',
                'password.*',
                'two-factor.*',
                'verification.*',
                'platform.*',
                'audit-logs.index',
                'license.error',
            ) || $request->is('broadcasting/auth');

            // S'il essaie d'accéder à un module métier sans hôpital sélectionné
            if (!session()->has('selected_hospital_id') && !$exempted) {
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
