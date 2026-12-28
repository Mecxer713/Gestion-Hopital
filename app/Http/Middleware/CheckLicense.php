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
use Symfony\Component\HttpFoundation\Response;

class CheckLicense
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (auth()->check() && !auth()->user()->hasRole('SuperAdmin')) {
            $proprietaite = auth()->user()->proprietaite;
            
            if ($proprietaite) {
                $licenseService = app(\App\Services\LicenseService::class);
                $limitInfo = $licenseService->checkConsultationLimit($proprietaite);

                // Les administrateurs sont prévenus avant d'atteindre les limites de leur licence.
                if (auth()->user()->hasRole('Admin') && $request->isMethod('GET')) {
                    $limitInfo['usage'] = $licenseService->usage($proprietaite);
                }

                // Share info via request attributes so HandleInertiaRequests can pick it up
                $request->attributes->set('licenseInfo', $limitInfo);

                if (!$limitInfo['has_license'] && $limitInfo['limit_reached']) {
                    // Allowed routes even when blocked
                    $allowedRoutes = ['license.*', 'logout', 'profile.*'];
                    $isAllowed = false;
                    foreach ($allowedRoutes as $routePattern) {
                        if ($request->routeIs($routePattern)) {
                            $isAllowed = true;
                            break;
                        }
                    }

                    if ($request->wantsJson() || $request->is('api/*')) {
                        if (!$isAllowed) {
                            return response()->json(['message' => 'Licence expirée ou limite atteinte.'], 403);
                        }
                    } else {
                        if (!$isAllowed) {
                            return redirect()->route('license.error');
                        }
                    }
                }
            }
        }

        return $next($request);
    }
}
