<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Confidentialite\Http\Middleware;

use App\Droits\Droits;
use App\Modules\Extensions;
use Closure;
use Illuminate\Http\Request;
use Modules\Confidentialite\Models\AccesUrgence;
use Modules\Confidentialite\Services\PatientDeLaRequete;
use Symfony\Component\HttpFoundation\Response;

/**
 * Une personne affectée à un ou plusieurs services ne modifie que les dossiers des patients
 * de ces services, ou de sa file. En urgence, elle ouvre le dossier avec un motif.
 */
class LimiterAuService
{
    public function __construct(private Droits $droits) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user || $request->isMethodSafe() || ! $this->clinique($request) || ! $this->droits->ouvreRoute($user, (string) $request->route()->getName())) {
            return $next($request);
        }
        $services = $user->services()->pluck('services.id')->all();
        $patient = $services ? PatientDeLaRequete::trouver($request, true) : null;
        if (! $patient || AccesUrgence::ouvert($user, $patient) || in_array(true, Extensions::appeler('patient.rattache', $user, $patient, $services), true)) {
            return $next($request);
        }

        $message = 'Ce patient n\'est pas dans votre service.';
        if ($request->expectsJson() && ! $request->hasHeader('X-Inertia')) {
            return response()->json(['message' => $message], 403);
        }
        if (! $user->can('BRIS_DE_GLACE:CREATE')) {
            return redirect()->back()->with('error', "{$message} Vous pouvez le consulter, mais pas modifier son dossier.");
        }

        return redirect()->route('acces-urgence.create', $patient)->with('warning', "{$message} Rien n'a été enregistré.");
    }

    private function clinique(Request $request): bool
    {
        foreach ($request->route()?->gatherMiddleware() ?? [] as $m) {
            if (is_string($m) && str_starts_with($m, 'can:') && ($this->droits->catalogue()[explode(':', $m)[1]]['clinique'] ?? false)) {
                return ! $request->routeIs('acces-urgence.*');
            }
        }

        return false;
    }
}
