<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Proprietaite;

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
