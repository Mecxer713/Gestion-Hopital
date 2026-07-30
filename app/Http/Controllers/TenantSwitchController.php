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
        } else {
            session()->forget('selected_hospital_id');
        }

        // Si la requête provient d'une page nécessitant un contexte, rediriger vers le dashboard
        // lors d'un dé-sélection. Mais ici, on va simplifier et juste rediriger vers le referer.
        return redirect()->back();
    }
}
