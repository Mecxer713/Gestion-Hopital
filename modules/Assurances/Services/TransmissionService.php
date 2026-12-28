<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Assurances\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Modules\Assurances\Models\ConnexionPayeur;
use Modules\Assurances\Models\Transmission;
use Modules\Facturation\Models\ReleveEntreprise;

/**
 * Relevé au format d'échange. Aucune donnée médicale : le détail se limite à ce qu'il faut pour payer.
 * Il n'existe pas de norme unique en République démocratique du Congo, chaque payeur adapte donc la lecture.
 */
class TransmissionService
{
    public function contenu(ReleveEntreprise $releve): array
    {
        $releve->loadMissing('entreprise', 'lignes.facture', 'proprietaite');

        return [
            'version' => 1,
            'releve' => $releve->num_releve,
            'periode' => $releve->periode->format('Y-m'),
            'etablissement' => $releve->proprietaite->nom_firme,
            'payeur' => $releve->entreprise->nom_entrep,
            'devise' => $releve->devise,
            'montant' => (float) $releve->montant,
            'factures' => $releve->lignes->map(fn ($l) => [
                'numero' => $l->facture->num_facture, 'date' => (string) $l->facture->date_facture, 'beneficiaire' => $l->facture->nom_patient, 'num_affilie' => $l->num_affilie,
                'total' => (float) $l->facture->montant_total, 'taux' => $l->taux, 'part_payeur' => $l->montant,
            ])->values()->all(),
        ];
    }

    public function csv(ReleveEntreprise $releve): string
    {
        $contenu = $this->contenu($releve);
        $sortie = fopen('php://temp', 'r+');
        fwrite($sortie, "\xEF\xBB\xBF");
        $ligne = fn (array $valeurs) => fputcsv($sortie, array_map(fn ($v) => is_string($v) && preg_match('/^[=+\-@\t\r]/', $v) ? "'{$v}" : $v, $valeurs), ';', '"', '');
        $ligne(['Relevé', 'Mois', 'Facture', 'Date', 'Bénéficiaire', 'N° affilié', 'Total', 'Taux', 'Part du payeur', 'Devise']);
        foreach ($contenu['factures'] as $f) {
            $ligne([$contenu['releve'], $contenu['periode'], ...array_values($f), $contenu['devise']]);
        }
        rewind($sortie);

        return stream_get_contents($sortie);
    }

    /** Envoi direct au serveur du payeur. Un échec est gardé et l'envoi peut être refait : le numéro de relevé évite les doublons. */
    public function envoyer(ReleveEntreprise $releve, ConnexionPayeur $connexion): Transmission
    {
        $ip = $this->adresse($connexion->url);
        try {
            $reponse = Http::timeout(20)->connectTimeout(5)->withoutRedirecting()->acceptJson()
                // L'adresse vérifiée est celle qui reçoit l'envoi, même si le nom de domaine change entre-temps.
                ->withOptions(['curl' => [CURLOPT_RESOLVE => [parse_url($connexion->url, PHP_URL_HOST).':'.(parse_url($connexion->url, PHP_URL_PORT) ?: 443).":{$ip}"]]])
                ->when($connexion->jeton, fn ($h) => $h->withToken($connexion->jeton))
                ->withHeaders(['Idempotency-Key' => $releve->num_releve])->post($connexion->url, $this->contenu($releve));
            $resultat = $reponse->successful()
                ? ['statut' => Transmission::ENVOYEE, 'reference' => mb_substr((string) (is_scalar($r = $reponse->json('reference')) ? $r : ''), 0, 100) ?: null]
                : ['statut' => Transmission::ECHEC, 'message' => "Le serveur du payeur a répondu {$reponse->status()}."];
        } catch (\Illuminate\Http\Client\ConnectionException) {
            $resultat = ['statut' => Transmission::ECHEC, 'message' => 'Le serveur du payeur ne répond pas.'];
        }

        return $this->noter($releve, 'Connexion', $resultat);
    }

    public function noter(ReleveEntreprise $releve, string $canal, array $resultat): Transmission
    {
        return Transmission::create(['proprietaite_id' => $releve->proprietaite_id, 'releve_entreprise_id' => $releve->id, 'user_id' => auth()->id(), 'canal' => $canal, ...$resultat]);
    }

    /** Le serveur du payeur doit être sur Internet : on refuse le réseau interne de l'hôpital. */
    public function adresse(string $url): string
    {
        $hote = parse_url($url, PHP_URL_HOST);
        $ip = $hote && parse_url($url, PHP_URL_SCHEME) === 'https' ? gethostbyname($hote) : '';
        if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            throw ValidationException::withMessages(['url' => 'Cette adresse doit commencer par https:// et désigner un serveur public joignable.']);
        }

        return $ip;
    }
}
