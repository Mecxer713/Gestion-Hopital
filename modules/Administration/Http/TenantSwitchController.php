<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Administration\Http;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class TenantSwitchController extends Controller
{
    /**
     * Change le contexte (hôpital actif) pour le Super Administrateur.
     */
    public function switch(Request $request)
    {
        $request->validate([
            'hospital_id' => 'nullable|exists:proprietaites,id',
        ]);

        if ($request->hospital_id) {
            session(['selected_hospital_id' => $request->hospital_id]);
            return redirect()->back();
        } else {
            session()->forget('selected_hospital_id');
            return redirect()->route('dashboard');
        }
    }
}
