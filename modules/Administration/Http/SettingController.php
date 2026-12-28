<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Administration\Http;

use App\Http\Controllers\Controller;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class SettingController extends Controller
{
    /**
     * Affiche la page des paramètres de l'hôpital.
     */
    public function index(Request $request)
    {
        $proprietaire = Tenant::current();
        
        if (!$proprietaire) {
            abort(403, "Aucun établissement associé.");
        }

        return Inertia::render('Settings/Index', [
            'settings' => [
                'general' => [
                    'nom_firme'  => $proprietaire->nom_firme,
                    'slogan'     => $proprietaire->slogan,
                    'adresse'    => $proprietaire->adresse,
                    'ville'      => $proprietaire->ville,
                    'code_postal'=> $proprietaire->code_postal,
                    'province'   => $proprietaire->province,
                    'pays'       => $proprietaire->pays,
                    'telephone'  => $proprietaire->telephone,
                    'telephone2' => $proprietaire->telephone2,
                    'email'      => $proprietaire->email,
                    'site_web'   => $proprietaire->site_web,
                    'logo_url'   => $proprietaire->logo_url,
                    'description'=> $proprietaire->description,
                ],
                'financial' => $proprietaire->financial_settings ?? [
                    'default_currency'   => 'USD',
                    'allowed_currencies' => ['USD', 'CDF', 'EUR'],
                    'decimal_places'     => 2,
                    'symbol_position'    => 'before',
                ],
                'fiscal' => array_merge([
                    'tva_enabled'   => false,
                    'tva_rate'      => 16,
                    'tax_name'      => 'TVA',
                    'nif'           => '',
                    'num_tva'       => '',
                    'regime_fiscal' => '',
                    'groupe_defaut' => 'A',
                    'groupes_taxe' => [],
                ], $proprietaire->fiscal_settings ?? []),
                'legal' => array_merge([
                    'rccm'               => '',
                    'num_autorisation'   => '',
                    'num_identification' => '',
                    'registre_commerce'  => '',
                    'autorite_tutelle'   => '',
                ], $proprietaire->legal_settings ?? []),
                'bank' => array_merge([
                    'nom_banque'      => '',
                    'titulaire'       => '',
                    'num_compte'      => '',
                    'iban'            => '',
                    'swift_bic'       => '',
                    'mobile_money'    => '',
                ], $proprietaire->bank_settings ?? []),
                'document' => $proprietaire->document_settings ?? [
                    'footer_text'       => '',
                    'legal_mentions'    => '',
                    'thank_you_message' => 'Merci pour votre confiance.',
                    'bank_info'         => '',
                    'terms'             => '',
                ],
            ]
        ]);
    }

    /**
     * Met à jour les informations générales.
     */
    public function updateGeneral(Request $request)
    {
        $validated = $request->validate([
            'nom_firme'   => 'required|string|max:255',
            'slogan'      => 'nullable|string|max:255',
            'adresse'     => 'nullable|string|max:255',
            'ville'       => 'nullable|string|max:255',
            'code_postal' => 'nullable|string|max:20',
            'province'    => 'nullable|string|max:255',
            'pays'        => 'nullable|string|max:255',
            'telephone'   => 'nullable|string|max:50',
            'telephone2'  => 'nullable|string|max:50',
            'email'       => 'nullable|email|max:255',
            'site_web'    => 'nullable|string|max:255',
            'description' => 'nullable|string',
        ]);

        $proprietaire = Tenant::current();
        if ($proprietaire) {
            $proprietaire->update($validated);
        }

        return redirect()->back()->with('success', 'Informations générales mises à jour.');
    }

    /**
     * Upload du logo.
     */
    public function uploadLogo(Request $request)
    {
        $request->validate([
            'logo' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
        ]);

        $proprietaire = Tenant::current();
        if (!$proprietaire) {
            return redirect()->back()->with('error', 'Établissement introuvable.');
        }

        // Supprimer l'ancien logo
        if ($proprietaire->logo && $proprietaire->logo !== 'default.png') {
            Storage::disk('public')->delete($proprietaire->logo);
        }

        $path = $request->file('logo')->store('logos', 'public');
        $proprietaire->update(['logo' => $path]);

        return redirect()->back()->with('success', 'Logo mis à jour avec succès.');
    }

    /**
     * Supprime le logo et revient au logo par défaut.
     */
    public function deleteLogo(Request $request)
    {
        $proprietaire = Tenant::current();
        if ($proprietaire && $proprietaire->logo && $proprietaire->logo !== 'default.png') {
            Storage::disk('public')->delete($proprietaire->logo);
            $proprietaire->update(['logo' => null]);
        }

        return redirect()->back()->with('success', 'Logo supprimé. Le logo par défaut sera utilisé.');
    }

    /**
     * Met à jour les paramètres financiers.
     */
    public function updateFinancial(Request $request)
    {
        $validated = $request->validate([
            'default_currency'   => 'required|string|max:10',
            'allowed_currencies' => 'required|array',
            'allowed_currencies.*' => 'string|max:10',
            'decimal_places'     => 'required|integer|min:0|max:4',
            'symbol_position'    => 'required|string|in:before,after',
        ]);

        $proprietaire = Tenant::current();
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
            'tva_enabled'   => 'required|boolean',
            'tva_rate'      => 'required|numeric|min:0|max:100',
            'tax_name'      => 'required|string|max:50',
            'nif'           => 'nullable|string|max:50',
            'num_tva'       => 'nullable|string|max:50',
            'regime_fiscal' => 'nullable|string|max:100',
            'groupe_defaut' => 'nullable|string|regex:/^[A-Z]{1,2}$/',
            'groupes_taxe' => 'nullable|array|max:20',
            'groupes_taxe.*.code' => 'required|string|distinct|different:groupe_defaut|regex:/^[A-Z]{1,2}$/',
            'groupes_taxe.*.libelle' => 'nullable|string|max:60',
            'groupes_taxe.*.taux' => 'required|numeric|min:0|max:100',
        ], [], ['groupes_taxe.*.code' => 'code du groupe', 'groupes_taxe.*.taux' => 'taux du groupe']);

        $proprietaire = Tenant::current();
        if ($proprietaire) {
            $proprietaire->update(['fiscal_settings' => $validated]);
        }

        return redirect()->back()->with('success', 'Paramètres de fiscalité mis à jour.');
    }

    /**
     * Met à jour les informations légales.
     */
    public function updateLegal(Request $request)
    {
        $validated = $request->validate([
            'rccm'               => 'nullable|string|max:100',
            'num_autorisation'   => 'nullable|string|max:100',
            'num_identification' => 'nullable|string|max:100',
            'registre_commerce'  => 'nullable|string|max:100',
            'autorite_tutelle'   => 'nullable|string|max:255',
        ]);

        $proprietaire = Tenant::current();
        if ($proprietaire) {
            $proprietaire->update(['legal_settings' => $validated]);
        }

        return redirect()->back()->with('success', 'Informations légales mises à jour.');
    }

    /**
     * Met à jour les coordonnées bancaires.
     */
    public function updateBank(Request $request)
    {
        $validated = $request->validate([
            'nom_banque'   => 'nullable|string|max:100',
            'titulaire'    => 'nullable|string|max:100',
            'num_compte'   => 'nullable|string|max:50',
            'iban'         => 'nullable|string|max:50',
            'swift_bic'    => 'nullable|string|max:20',
            'mobile_money' => 'nullable|string|max:100',
        ]);

        $proprietaire = Tenant::current();
        if ($proprietaire) {
            $proprietaire->update(['bank_settings' => $validated]);
        }

        return redirect()->back()->with('success', 'Coordonnées bancaires mises à jour.');
    }

    /**
     * Met à jour les paramètres documentaires.
     */
    public function updateDocument(Request $request)
    {
        $validated = $request->validate([
            'footer_text'       => 'nullable|string',
            'legal_mentions'    => 'nullable|string',
            'thank_you_message' => 'nullable|string',
            'bank_info'         => 'nullable|string',
            'terms'             => 'nullable|string',
        ]);

        $proprietaire = Tenant::current();
        if ($proprietaire) {
            $proprietaire->update(['document_settings' => $validated]);
        }

        return redirect()->back()->with('success', 'Modèles de documents mis à jour.');
    }
}
