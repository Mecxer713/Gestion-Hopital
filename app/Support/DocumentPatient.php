<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace App\Support;

use Illuminate\Database\Eloquent\Model;
use Symfony\Component\HttpFoundation\Response;

/**
 * Document qu'un patient peut ouvrir par un lien. Chaque module fournit les siens par le
 * point d'extension « portail », sous un nom court comme « facture ».
 */
abstract class DocumentPatient
{
    /** Rôles autorisés à envoyer ce type de document. */
    abstract public function droit(): string;

    /** Documents du patient qui peuvent partir. @return array<int, array{id: int, titre: string}> */
    abstract public function lister(int $patient): array;

    /** Le document, seulement s'il est à ce patient et peut encore être montré. */
    abstract public function trouver(int $id, int $patient): ?Model;

    /** @return array{titre: string, lignes: array<string, string>, payer: ?array{montant: float, devise: string, telephone: ?string}} */
    abstract public function resume(Model $document): array;

    abstract public function pdf(Model $document): Response;

    /** Lance un paiement et donne l'adresse où le patient le termine. Null si ce document ne se paie pas. */
    public function payer(Model $document, string $telephone): ?string
    {
        return null;
    }

    /** Vérifie les paiements lancés avant d'afficher le document. */
    public function actualiser(Model $document): void {}
}
