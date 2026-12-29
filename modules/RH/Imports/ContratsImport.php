<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\RH\Imports;

use App\Support\Import;
use Illuminate\Validation\ValidationException;
use Modules\Administration\Models\Agent;
use Modules\RH\Http\ContratController;
use Modules\RH\Models\Contrat;

/** Contrats du personnel depuis Excel. L'agent est retrouvé par son nom. */
class ContratsImport extends Import
{
    public function nom(): string
    {
        return 'contrats';
    }

    public function colonnes(): array
    {
        return [
            'agent_id' => ['Agent', Agent::orderBy('noms')->value('noms') ?? 'Nom complet de l\'agent'], 'type' => ['Contrat', 'Durée indéterminée'], 'fonction' => ['Fonction', 'Infirmier de jour'], 'debut:date' => ['Début', now()->format('d/m/Y')],
            'fin:date' => ['Fin', null], 'jours_conge' => ['Jours de congé par an', 30], 'note' => ['Note', null],
        ];
    }

    public function preparer(array $ligne): array
    {
        $agents = Agent::where('noms', $ligne['agent_id'])->pluck('id');
        if ($agents->count() !== 1) {
            throw ValidationException::withMessages(['agent_id' => $agents->isEmpty() ? "Aucun agent ne s'appelle « {$ligne['agent_id']} »." : "Plusieurs agents s'appellent « {$ligne['agent_id']} » : ajoutez ce contrat à l'écran."]);
        }

        return ['agent_id' => $agents[0], 'jours_conge' => $ligne['jours_conge'] ?? 30] + $ligne;
    }

    public function regles(array $ligne): array
    {
        return ContratController::regles();
    }

    public function enregistrer(array $ligne): void
    {
        Contrat::create($ligne);
    }
}
