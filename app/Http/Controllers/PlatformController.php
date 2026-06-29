<?php

namespace App\Http\Controllers;

use App\Models\Proprietaite;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Str;

class PlatformController extends Controller
{
    public function index()
    {
        $hospitals = Proprietaite::with('activeLicense')->latest()->paginate(15);
        return Inertia::render('Platform/Hospitals/Index', [
            'hospitals' => $hospitals
        ]);
    }

    public function generateLicense(Request $request, Proprietaite $hospital, \App\Services\LicenseService $licenseService)
    {
        $request->validate([
            'license_status' => 'required|in:active,expired,suspended,revoked',
            'expires_at' => 'required|date',
            'max_users' => 'required|integer|min:1',
            'max_patients' => 'required|integer|min:1',
        ]);

        $license = $licenseService->generateLicense(
            $request->max_users,
            $request->max_patients,
            \Carbon\Carbon::parse($request->expires_at)
        );
        $license->status = $request->license_status;
        $license->save();

        if ($request->license_status === 'active') {
            $licenseService->activateLicense($hospital, $license->key);
        } else {
            $license->update(['proprietaite_id' => $hospital->id]);
        }

        return redirect()->back()->with('success', 'Licence générée et associée avec succès. Clé : ' . $license->key);
    }
}
