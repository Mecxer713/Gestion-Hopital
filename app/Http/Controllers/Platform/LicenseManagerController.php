<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\License;
use App\Models\Proprietaite;
use App\Services\LicenseService;
use Carbon\Carbon;

class LicenseManagerController extends Controller
{
    protected LicenseService $licenseService;

    public function __construct(LicenseService $licenseService)
    {
        $this->licenseService = $licenseService;
    }

    public function index(Request $request)
    {
        $query = License::with('proprietaite')->latest();

        if ($request->has('search') && $request->search != '') {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->whereLike('key', "%{$search}%")
                  ->orWhereHas('proprietaite', fn ($h) => $h->whereLike('nom_firme', "%{$search}%"));
            });
        }

        if ($request->has('status') && $request->status != '') {
            $query->where('status', $request->status);
        }

        $licenses = $query->paginate(15)->withQueryString();
        $proprietaires = Proprietaite::select('id', 'nom_firme')->get();

        return Inertia::render('Platform/Licenses/Index', [
            'licenses' => $licenses,
            'proprietaires' => $proprietaires,
            'filters' => $request->only(['search', 'status'])
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'max_users' => 'required|integer|min:1',
            'max_patients' => 'required|integer|min:1',
            'expires_at' => 'nullable|date|after:today',
        ]);

        $expiresAt = ! empty($validated['expires_at']) ? Carbon::parse($validated['expires_at']) : null;
        
        $license = $this->licenseService->generateLicense(
            $validated['max_users'],
            $validated['max_patients'],
            $expiresAt
        );

        return redirect()->back()->with('success', 'Licence générée avec succès.');
    }

    public function revoke(Request $request, License $license)
    {
        $validated = $request->validate([
            'reason' => 'required|string|min:5'
        ]);

        $this->licenseService->revokeLicense($license, $validated['reason']);

        return redirect()->back()->with('success', 'La licence a été révoquée.');
    }

    public function renew(Request $request, License $license)
    {
        $validated = $request->validate([
            'expires_at' => 'required|date|after:today'
        ]);

        $this->licenseService->renewLicense($license, Carbon::parse($validated['expires_at']));

        return redirect()->back()->with('success', 'La licence a été renouvelée/réactivée.');
    }
}
