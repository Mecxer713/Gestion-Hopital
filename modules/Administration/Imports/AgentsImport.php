<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Administration\Imports;

use App\Support\Import;
use Illuminate\Support\Str;
use Modules\Administration\Http\Requests\StoreAgentRequest;
use Modules\Administration\Services\AgentService;

/** Agents depuis Excel. Avec un e-mail, un compte est créé : la personne choisit son mot de passe par « Mot de passe oublié ». */
class AgentsImport extends Import
{
    public function __construct(private AgentService $agents) {}

    public function nom(): string
    {
        return 'agents';
    }

    public function colonnes(): array
    {
        return [
            'noms' => ['Nom complet', 'Jean Exemple'], 'categorie' => ['Catégorie', 'Infirmier'], 'qualification' => ['Qualification', 'Infirmier A1'], 'telephone' => ['Téléphone', '0990000000'],
            'adresse' => ['Adresse', '12 avenue du Marché'], 'etatcivil' => ['État civil', 'Célibataire'], 'nombreEnfant' => ['Enfants', 0], 'dateCreation:date' => ['Embauche', now()->format('d/m/Y')], 'email' => ['E-mail', 'jean@exemple.org'],
        ];
    }

    public function preparer(array $ligne): array
    {
        return ['nombreEnfant' => $ligne['nombreEnfant'] ?? 0, 'dateCreation' => $ligne['dateCreation'] ?? today()->toDateString()] + $ligne;
    }

    public function regles(array $ligne): array
    {
        return ['email' => 'nullable|email|max:255|unique:users,email'] + (new StoreAgentRequest)->rules();
    }

    public function enregistrer(array $ligne): void
    {
        $this->agents->creer($ligne, auth()->user(), Str::password(40));
    }
}
