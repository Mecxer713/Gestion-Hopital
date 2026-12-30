<?php

namespace App\Licensing;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Route middleware `license.module:<code>[,<code>…]` — the request passes when one of the modules is licensed.
 * While LICENSE_ENFORCE is false (default), nothing is blocked: the refusal is only logged.
 */
class EnsureLicensedModule
{
    /** @var LicenseClient */
    private $license;

    public function __construct(LicenseClient $license)
    {
        $this->license = $license;
    }

    public function handle(Request $request, Closure $next, string ...$modules)
    {
        foreach ($modules as $module) {
            if ($this->license->allows($module)) {
                return $next($request);
            }
        }

        if (! $this->license->enforced()) {
            Log::info('[FAVORIX licence] Module hors licence (non bloqué : LICENSE_ENFORCE=false).', ['modules' => $modules, 'path' => $request->path()]);

            return $next($request);
        }

        $labels = array_map(fn ($m) => (string) (config('favorix_license.modules')[$m] ?? $m), $modules);
        $message = 'Ce module n’est pas inclus dans votre licence : '.implode(', ', $labels).'.';
        if ($request->expectsJson()) {
            return response()->json(['message' => $message, 'reason' => 'MODULE_NOT_LICENSED', 'modules' => $modules], 403);
        }
        abort(403, $message);
    }
}
