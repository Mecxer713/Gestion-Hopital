<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Administration\Http;

use App\Http\Controllers\Controller;
use App\Models\License;
use App\Models\Proprietaite;
use App\Services\LicenseService;
use App\Support\Tableau;
use Carbon\Carbon;
use Illuminate\Http\Request;

class LicenseManagerController extends Controller
{
    protected LicenseService $licenseService;

    public function __construct(LicenseService $licenseService)
    {
        $this->licenseService = $licenseService;
    }

    public function index()
    {
        // La clé n'est pas exportée : elle active une licence à qui la détient.
        return Tableau::de(License::with('proprietaite')->latest()->latest('id'), 'LICENCES')
            ->chercher('Hôpital ou clé', 'key', 'proprietaite.nom_firme')
            ->choix('status', 'Statut', ['active' => 'Active', 'expired' => 'Expirée', 'suspended' => 'Suspendue', 'revoked' => 'Révoquée'])
            ->dates('expires_at', 'Expiration')
            ->excel('licences', [
                'Hôpital' => 'proprietaite.nom_firme', 'Statut' => 'status', 'Créée le' => 'created_at', 'Expire le' => 'expires_at', 'Utilisateurs' => 'max_users', 'Patients' => 'max_patients', 'Motif de révocation' => 'revocation_reason',
            ])
            ->rendre('Platform/Licenses/Index', 'licenses', fn () => ['proprietaires' => Proprietaite::select('id', 'nom_firme')->get()], 20);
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
