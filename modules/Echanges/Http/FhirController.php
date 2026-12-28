<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Echanges\Http;

use App\Http\Controllers\Controller;
use App\Modules\Extensions;
use App\Support\Tenant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Modules\Echanges\Models\ClientApi;
use Modules\Echanges\Services\ServeurFhir;
use Modules\Patients\Models\Patient;

/** API en lecture seule, au format HL7 FHIR R4. */
class FhirController extends Controller
{
    private const PARAMETRES = ['patient', 'identifier', '_lastUpdated', '_count', '_offset', '_format'];

    public function __construct(private ServeurFhir $fhir) {}

    /** Description du serveur, publique comme le veut la norme : elle ne contient aucune donnée. */
    public function metadata()
    {
        return $this->reponse([
            'resourceType' => 'CapabilityStatement',
            'status' => 'active',
            'date' => now()->toDateString(),
            'kind' => 'instance',
            'fhirVersion' => ServeurFhir::VERSION,
            'format' => ['json'],
            'software' => ['name' => 'FAVORIX HEALTH'],
            'implementation' => ['description' => 'FAVORIX HEALTH, Favor Service', 'url' => url('api/fhir')],
            'rest' => [[
                'mode' => 'server',
                'security' => ['description' => 'Jeton remis par l\'hôpital, dans l\'en-tête Authorization: Bearer.'],
                'resource' => array_map(fn (string $type) => [
                    'type' => $type,
                    'interaction' => [['code' => 'read'], ['code' => 'search-type']],
                    'searchParam' => [
                        ...($type === 'Patient' ? [['name' => 'identifier', 'type' => 'token']] : [['name' => 'patient', 'type' => 'reference']]),
                        ['name' => '_lastUpdated', 'type' => 'date'],
                    ],
                ], array_keys($this->fhir->ressources())),
            ]],
        ]);
    }

    public function chercher(Request $request, string $type)
    {
        return $this->executer($request, $type, function () use ($request, $type) {
            // Un critère ignoré en silence donnerait trop de dossiers.
            if ($inconnus = array_diff(array_keys($request->query()), self::PARAMETRES)) {
                return $this->erreur(400, 'not-supported', 'Critère non reconnu : ' . implode(', ', $inconnus) . '.');
            }
            if (array_filter($request->query(), 'is_array')) {
                return $this->erreur(400, 'invalid', 'Un critère ne peut être donné qu\'une fois.');
            }
            $patient = $request->query('patient');
            if ($patient !== null && ! preg_match('/^(?:Patient\/)?dossier-(\d+)$/', $patient, $trouve)) {
                return $this->erreur(400, 'invalid', 'patient doit avoir la forme Patient/dossier-123.');
            }
            $depuis = $request->query('_lastUpdated');
            if ($depuis !== null && ! preg_match('/^ge(\d{4}-\d{2}-\d{2}.*)$/', $depuis, $date)) {
                return $this->erreur(400, 'invalid', '_lastUpdated doit avoir la forme ge2026-01-31.');
            }
            if ($request->query('identifier') !== null && $type !== 'Patient') {
                return $this->erreur(400, 'not-supported', 'identifier ne concerne que Patient.');
            }

            $nombre = min(100, max(1, (int) $request->query('_count', 20)));
            $debut = max(0, (int) $request->query('_offset', 0));
            try {
                $depuis = $depuis ? Carbon::parse($date[1]) : null;
            } catch (\Throwable) {
                return $this->erreur(400, 'invalid', '_lastUpdated n\'est pas une date.');
            }
            $resultat = $this->fhir->chercher($type, [
                'patient' => $trouve[1] ?? null,
                'identifier' => ($v = $request->query('identifier')) === null ? null : last(explode('|', $v)),
                'depuis' => $depuis,
            ], $debut, $nombre);
            foreach (array_unique(array_filter(array_column($resultat['entrees'], 'patient_id'))) as $id) {
                $this->tracer($request, $id, $type);
            }

            $lien = fn (int $offset) => url("api/fhir/{$type}") . '?' . http_build_query([...$request->query(), '_count' => $nombre, '_offset' => $offset]);

            return $this->reponse([
                'resourceType' => 'Bundle',
                'type' => 'searchset',
                'total' => $resultat['total'],
                'link' => [
                    ['relation' => 'self', 'url' => $lien($debut)],
                    ...($debut + $nombre < $resultat['total'] ? [['relation' => 'next', 'url' => $lien($debut + $nombre)]] : []),
                ],
                'entry' => array_map(fn ($e) => [
                    'fullUrl' => url("api/fhir/{$type}/{$e['ressource']['id']}"), 'resource' => $e['ressource'], 'search' => ['mode' => 'match'],
                ], $resultat['entrees']),
            ]);
        });
    }

    public function lire(Request $request, string $type, string $id)
    {
        return $this->executer($request, $type, function () use ($request, $type, $id) {
            $entree = $this->fhir->lire($type, $id);
            if (! $entree) {
                return $this->erreur(404, 'not-found', "{$type}/{$id} est introuvable.");
            }
            $this->tracer($request, $entree['patient_id'], $type);

            return $this->reponse($entree['ressource']);
        });
    }

    /** Vérifie le jeton et ses droits, puis limite tout le traitement à l'hôpital du client. */
    private function executer(Request $request, string $type, callable $action): JsonResponse
    {
        $client = ClientApi::parJeton($request->bearerToken());
        if (! $client) {
            return $this->erreur(401, 'login', 'Jeton absent, expiré ou révoqué.')->header('WWW-Authenticate', 'Bearer');
        }
        if (! isset($this->fhir->ressources()[$type])) {
            return $this->erreur(404, 'not-supported', "Ressource {$type} inconnue.");
        }
        if (! in_array($type, $client->ressources, true)) {
            return $this->erreur(403, 'forbidden', "Ce jeton ne permet pas de lire {$type}.");
        }
        $request->attributes->set('client_api', $client);
        ClientApi::withoutGlobalScopes()->whereKey($client->id)->toBase()->update(['utilise_le' => now()]);

        return Tenant::pour($client->proprietaite_id, $action);
    }

    private function tracer(Request $request, int $patient, string $type): void
    {
        if ($patient = Patient::withTrashed()->find($patient)) {
            Extensions::appeler('acces.tracer', $patient, 'Consultation', "API {$type}", 'Logiciel : ' . $request->attributes->get('client_api')->nom);
        }
    }

    private function erreur(int $statut, string $code, string $message): JsonResponse
    {
        return $this->reponse(['resourceType' => 'OperationOutcome', 'issue' => [['severity' => 'error', 'code' => $code, 'diagnostics' => $message]]], $statut);
    }

    private function reponse(array $donnees, int $statut = 200): JsonResponse
    {
        return response()->json($donnees, $statut, ['Content-Type' => 'application/fhir+json; charset=utf-8', 'Cache-Control' => 'no-store'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
