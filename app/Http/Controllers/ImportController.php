<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace App\Http\Controllers;

use App\Support\Import;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

/** Modèle Excel et envoi du fichier rempli, pour toutes les listes déclarées avec Acces::import(). */
class ImportController extends Controller
{
    public function modele(Request $request)
    {
        $import = $this->import($request);

        return Excel::download($import->modele(), 'modele-' . Str::slug($import->nom()) . '.xlsx');
    }

    public function store(Request $request)
    {
        abort_unless(Tenant::id(), 403, 'Choisissez d\'abord un hôpital.');
        $request->validate(['fichier' => 'required|file|mimes:xlsx,xls,csv,txt|max:5120']);
        $import = $this->import($request);
        $nombre = $import->importer($request->file('fichier'));
        activity()->withProperties(['lignes' => $nombre])->log("Import Excel : {$import->nom()}");

        return redirect()->back()->with('success', "{$nombre} ligne(s) importée(s) : {$import->nom()}.");
    }

    private function import(Request $request): Import
    {
        return app($request->route()->defaults['import']);
    }
}
