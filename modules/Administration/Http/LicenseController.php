<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Administration\Http;

use App\Http\Controllers\Controller;
use App\Services\LicenseService;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Inertia\Inertia;

class LicenseController extends Controller
{
    public function index(LicenseService $licences)
    {
        $proprietaite = Tenant::current();
        $activeLicense = $proprietaite ? $proprietaite->activeLicense : null;

        return Inertia::render('License/Index', [
            'activeLicense' => $activeLicense,
            'usage' => $proprietaite ? $licences->usage($proprietaite) : null,
        ]);
    }

    public function activate(Request $request, LicenseService $licenseService)
    {
        $request->validate([
            'license_key' => 'required|string',
        ]);

        $proprietaite = Tenant::current();
        
        if (!$proprietaite) {
            return redirect()->back()->with('error', 'Hôpital introuvable.');
        }

        $success = $licenseService->activateLicense($proprietaite, $request->license_key);

        if ($success) {
            return redirect()->route('dashboard')->with('success', 'Licence activée avec succès.');
        }

        return redirect()->back()->with('error', 'Clé de licence invalide ou déjà utilisée.');
    }
}
