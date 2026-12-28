<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace App\Http\Controllers;

use App\Modules\Extensions;
use Illuminate\Http\Request;
use Inertia\Inertia;

class SearchController extends Controller
{
    /** Chaque module cherche chez lui, et seulement ce que cette personne peut ouvrir. */
    public function index(Request $request)
    {
        $terme = trim((string) $request->input('q'));

        return Inertia::render('Search', [
            'query' => $terme,
            'results' => $terme === '' ? [] : array_merge(...array_values(Extensions::appeler('recherche', $terme, $request->user())), ...[[]]),
        ]);
    }
}
