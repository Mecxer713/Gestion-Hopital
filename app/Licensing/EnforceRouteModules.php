<?php

namespace App\Licensing;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Added to the `web` group by LicensingServiceProvider: finds the licence module of the current route
 * without touching the route files, then applies the same rule as `license.module:<code>`.
 *
 * - `favorix_license.route_modules`: code => route name patterns (`payroll.*`), checked first;
 * - otherwise, with `favorix_license.namespace_modules`, a controller in `…\Modules\<Name>\…` belongs to module kebab(<Name>).
 *
 * Routes outside the catalogue, and routes that already carry `license.module:`, pass untouched.
 */
class EnforceRouteModules
{
    /** @var EnsureLicensedModule */
    private $gate;

    public function __construct(EnsureLicensedModule $gate)
    {
        $this->gate = $gate;
    }

    public function handle(Request $request, Closure $next)
    {
        $route = $request->route();
        if (! $route || ! is_object($route)) {
            return $next($request);
        }
        foreach ($route->gatherMiddleware() as $middleware) {
            if (is_string($middleware) && strpos($middleware, 'license.module:') === 0) {
                return $next($request);
            }
        }

        $module = self::moduleOf($request);

        return $module === null ? $next($request) : $this->gate->handle($request, $next, $module);
    }

    /** Licence module of the current route, or null when the route is outside the catalogue. */
    public static function moduleOf(Request $request): ?string
    {
        $catalogue = (array) config('favorix_license.modules', []);
        foreach ((array) config('favorix_license.route_modules', []) as $code => $patterns) {
            if (isset($catalogue[$code]) && $request->routeIs(...(array) $patterns)) {
                return (string) $code;
            }
        }

        if (config('favorix_license.namespace_modules', true)) {
            $action = (string) optional($request->route())->getActionName();
            if (preg_match('/(?:^|\\\\)Modules\\\\([A-Za-z0-9]+)\\\\/', $action, $match)) {
                $code = Str::kebab($match[1]);

                return isset($catalogue[$code]) ? $code : null;
            }
        }

        return null;
    }
}
