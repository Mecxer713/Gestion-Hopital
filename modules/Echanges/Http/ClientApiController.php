<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Echanges\Http;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Modules\Echanges\Models\ClientApi;
use Modules\Echanges\Services\ServeurFhir;

class ClientApiController extends Controller
{
    public function __construct(private ServeurFhir $fhir) {}

    public function index()
    {
        return Inertia::render('Echanges/Index', [
            'clients' => ClientApi::latest('id')->get(),
            'ressources' => array_keys($this->fhir->ressources()),
            'adresse' => url('api/fhir'),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nom' => 'required|string|max:255',
            'ressources' => 'required|array|min:1',
            'ressources.*' => ['distinct', Rule::in(array_keys($this->fhir->ressources()))],
            'expire_le' => 'required|date|after:today|before_or_equal:+2 years',
        ], [], ['nom' => 'nom du logiciel', 'expire_le' => 'date de fin']);

        $jeton = 'mcp_' . Str::random(48);
        ClientApi::create([...$data, 'jeton' => hash('sha256', $jeton), 'user_id' => $request->user()->id]);

        return redirect()->back()->with('success', 'Accès créé.')->with('identifiants', ['jeton' => $jeton]);
    }

    public function destroy(ClientApi $client)
    {
        $client->update(['revoque_le' => now()]);

        return redirect()->back()->with('success', "L'accès de {$client->nom} est coupé.");
    }
}
