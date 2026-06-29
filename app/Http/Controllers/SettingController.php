<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\Proprietaite;

class SettingController extends Controller
{
    /**
     * Affiche la page des paramètres de l'hôpital.
     */
    public function index(Request $request)
    {
        $proprietaire = $request->user()?->proprietaite;
        
        if (!$proprietaire) {
            abort(403, "Aucun établissement associé.");
        }

        return Inertia::render('Settings/Index', [
            'settings' => [
                'general' => [
                    'nom_firme' => $proprietaire->nom_firme,
                    'adresse'   => $proprietaire->adresse,
                    'ville'     => $proprietaire->ville,
                    'province'  => $proprietaire->province,
                    'pays'      => $proprietaire->pays,
                    'telephone' => $proprietaire->telephone,
                    'email'     => $proprietaire->email,
                    'site_web'  => $proprietaire->site_web,
                ],
                'financial' => $proprietaire->financial_settings ?? [
                    'default_currency' => 'USD',
                    'allowed_currencies' => ['USD', 'CDF', 'EUR'],
                    'decimal_places' => 2,
                    'symbol_position' => 'before', // 'before' ou 'after'
                ],
                'fiscal' => $proprietaire->fiscal_settings ?? [
                    'tva_enabled' => false,
                    'tva_rate' => 16,
                    'tax_name' => 'TVA',
                ],
                'document' => $proprietaire->document_settings ?? [
                    'footer_text' => '',
                    'legal_mentions' => '',
                    'thank_you_message' => 'Merci pour votre confiance.',
                    'bank_info' => '',
                    'terms' => '',
                ]
            ]
        ]);
    }

    /**
     * Met à jour les informations générales.
     */
    public function updateGeneral(Request $request)
    {
        $validated = $request->validate([
            'nom_firme' => 'required|string|max:255',
            'adresse'   => 'nullable|string|max:255',
            'ville'     => 'nullable|string|max:255',
            'province'  => 'nullable|string|max:255',
            'pays'      => 'nullable|string|max:255',
            'telephone' => 'nullable|string|max:50',
            'email'     => 'nullable|email|max:255',
            'site_web'  => 'nullable|string|max:255',
        ]);

        $proprietaire = $request->user()?->proprietaite;
        if ($proprietaire) {
            $proprietaire->update($validated);
        }

        return redirect()->back()->with('success', 'Informations générales mises à jour.');
    }

    /**
     * Met à jour les paramètres financiers.
     */
    public function updateFinancial(Request $request)
    {
        $validated = $request->validate([
            'default_currency' => 'required|string|max:10',
            'allowed_currencies' => 'required|array',
            'allowed_currencies.*' => 'string|max:10',
            'decimal_places' => 'required|integer|min:0|max:4',
            'symbol_position' => 'required|string|in:before,after',
        ]);

        $proprietaire = $request->user()?->proprietaite;
        if ($proprietaire) {
            $proprietaire->update(['financial_settings' => $validated]);
        }

        return redirect()->back()->with('success', 'Paramètres financiers mis à jour.');
    }

    /**
     * Met à jour les paramètres fiscaux.
     */
    public function updateFiscal(Request $request)
    {
        $validated = $request->validate([
            'tva_enabled' => 'required|boolean',
            'tva_rate' => 'required|numeric|min:0|max:100',
            'tax_name' => 'required|string|max:50',
        ]);

        $proprietaire = $request->user()?->proprietaite;
        if ($proprietaire) {
            $proprietaire->update(['fiscal_settings' => $validated]);
        }

        return redirect()->back()->with('success', 'Paramètres de fiscalité mis à jour.');
    }

    /**
     * Met à jour les paramètres documentaires.
     */
    public function updateDocument(Request $request)
    {
        $validated = $request->validate([
            'footer_text' => 'nullable|string',
            'legal_mentions' => 'nullable|string',
            'thank_you_message' => 'nullable|string',
            'bank_info' => 'nullable|string',
            'terms' => 'nullable|string',
        ]);

        $proprietaire = $request->user()?->proprietaite;
        if ($proprietaire) {
            $proprietaire->update(['document_settings' => $validated]);
        }

        return redirect()->back()->with('success', 'Modèles de documents mis à jour.');
    }
}
