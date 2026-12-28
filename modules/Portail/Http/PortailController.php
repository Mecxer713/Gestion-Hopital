<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Portail\Http;

use App\Http\Controllers\Controller;
use App\Modules\Extensions;
use App\Support\Tenant;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Modules\Portail\Models\LienPatient;
use Modules\Portail\Services\PortailService;

/** Côté patient, sans compte. Tout passe par dansLeLien(), qui limite la lecture à l'hôpital du lien. */
class PortailController extends Controller
{
    public function __construct(private PortailService $portail) {}

    public function ouvrir(Request $request, string $jeton)
    {
        return $this->dansLeLien($jeton, function (LienPatient $lien) use ($request, $jeton) {
            $base = ['jeton' => $jeton, 'hopital' => ['nom' => $lien->proprietaite->nom_firme, 'telephone' => $lien->proprietaite->telephone]];
            if (! $this->verifie($request, $lien)) {
                return Inertia::render('Portail/Ouvrir', [...$base, 'naissance' => $this->portail->parNaissance($lien->patient)]);
            }
            [$source, $document] = $this->document($lien);
            $source->actualiser($document);

            return Inertia::render('Portail/Ouvrir', [...$base, 'document' => $source->resume($document), 'expire_le' => $lien->expire_le->format('Y-m-d')]);
        });
    }

    public function verifier(Request $request, string $jeton)
    {
        $data = $request->validate(['reponse' => 'required|string|max:50']);

        return $this->dansLeLien($jeton, function (LienPatient $lien) use ($request, $jeton, $data) {
            if (! $this->portail->verifier($lien, $data['reponse'])) {
                return redirect()->route('portail.ouvrir', $jeton)->withErrors(['reponse' => 'Cette réponse ne correspond pas. Après plusieurs erreurs, le lien se bloque.']);
            }
            $request->session()->regenerate();
            $request->session()->put("portail.{$lien->id}", now()->timestamp);
            Extensions::appeler('acces.tracer', $lien->patient, 'Consultation', "Lien patient, {$lien->titre}", 'Le patient, par son lien');

            return redirect()->route('portail.ouvrir', $jeton);
        });
    }

    public function pdf(Request $request, string $jeton)
    {
        return $this->dansLeLien($jeton, function (LienPatient $lien) use ($request, $jeton) {
            if (! $this->verifie($request, $lien)) {
                return redirect()->route('portail.ouvrir', $jeton);
            }
            [$source, $document] = $this->document($lien);

            return $source->pdf($document);
        });
    }

    public function payer(Request $request, string $jeton)
    {
        $data = $request->validate(['telephone' => 'required|string|max:20']);

        return $this->dansLeLien($jeton, function (LienPatient $lien) use ($request, $jeton, $data) {
            $page = redirect()->route('portail.ouvrir', $jeton);
            if (! $this->verifie($request, $lien)) {
                return $page;
            }
            [$source, $document] = $this->document($lien);
            // Un paiement déjà lancé a pu aboutir : ne pas faire payer deux fois.
            $source->actualiser($document);
            if (! $source->resume($document)['payer']) {
                return $page;
            }
            try {
                $adresse = $source->payer($document, $data['telephone']);
            } catch (\Throwable $e) {
                Log::error("Paiement par le lien {$lien->id} : " . $e->getMessage());
                $adresse = null;
            }

            return $adresse ? Inertia::location($adresse) : $page->withErrors(['telephone' => 'Le service de paiement ne répond pas. Réessayez plus tard ou payez à la caisse.']);
        });
    }

    private function dansLeLien(string $jeton, Closure $action)
    {
        $lien = $this->portail->parJeton($jeton);
        // Même réponse pour un lien faux, coupé, bloqué ou expiré.
        $reponse = $lien
            ? Tenant::pour($lien->proprietaite_id, fn () => $lien->patient ? Router::toResponse(request(), $action($lien)) : null)
            : null;
        $reponse ??= Router::toResponse(request(), Inertia::render('Portail/Ouvrir', ['invalide' => true]));
        $reponse->headers->add(['Cache-Control' => 'no-store, private', 'Referrer-Policy' => 'no-referrer', 'X-Robots-Tag' => 'noindex, nofollow']);

        return $reponse;
    }

    private function verifie(Request $request, LienPatient $lien): bool
    {
        return now()->timestamp - (int) $request->session()->get("portail.{$lien->id}", 0) < config('portail.minutes') * 60;
    }

    private function document(LienPatient $lien): array
    {
        $source = $this->portail->types()[$lien->type] ?? abort(404);

        return [$source, $source->trouver($lien->document_id, $lien->patient_id) ?? abort(404)];
    }
}
