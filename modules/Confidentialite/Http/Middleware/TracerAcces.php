<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Confidentialite\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Modules\Confidentialite\Services\JournalAcces;
use Modules\Confidentialite\Services\PatientDeLaRequete;
use Symfony\Component\HttpFoundation\Response;

/**
 * Note chaque page qui montre ou modifie les données d'un patient, d'après les paramètres
 * de son adresse. Un nouveau module est donc suivi sans rien écrire de plus.
 */
class TracerAcces
{
    private const OBJETS = [
        'patients' => 'Dossier', 'consultations' => 'Consultation médicale', 'fiches' => 'Fiche', 'ordonnances' => 'Ordonnance', 'labo' => 'Examen de laboratoire',
        'imagerie' => 'Imagerie', 'factures' => 'Facture', 'paiements' => 'Paiement', 'hebergements' => 'Séjour', 'rendezvous' => 'Rendez-vous', 'delivrances' => 'Délivrance',
        'couvertures' => 'Couverture', 'confidentialite' => 'Confidentialité', 'urgences' => 'Urgences', 'maternite' => 'Maternité', 'diagnostics' => 'Diagnostic', 'transferts' => 'Transfert',
        'admissions' => 'Admission', 'soins' => 'Soins infirmiers', 'constantes' => 'Constantes', 'bloc' => 'Bloc opératoire', 'formulaires' => 'Fiche personnalisée', 'compte' => 'Compte du patient',
        'prises-en-charge' => 'Prise en charge', 'acces-urgence' => 'Accès d\'urgence', 'etiquettes' => 'Étiquette',
    ];

    public function __construct(private JournalAcces $journal) {}

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $user = $request->user();
        if ($user && $response->getStatusCode() < 400 && ($patient = PatientDeLaRequete::trouver($request))) {
            $nom = (string) $request->route()->getName();
            $prefixe = strtok($nom, '.');
            $this->journal->noter($patient, $request->isMethodSafe() ? 'Consultation' : 'Modification',
                self::OBJETS[$prefixe] ?? ucfirst($prefixe), $user->name, $user, $request->ip());
        }

        return $response;
    }
}
