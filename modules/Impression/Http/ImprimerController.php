<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Impression\Http;

use App\Http\Controllers\Controller;
use App\Modules\Extensions;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Modules\Impression\Models\Affectation;
use Modules\Impression\Models\Impression;
use Modules\Impression\Models\Imprimante;
use Modules\Impression\Models\ModeleEtiquette;
use Modules\Impression\Models\Poste;
use Modules\Impression\Services\EtiquetteService;
use Modules\Impression\Services\Reseau;

class ImprimerController extends Controller
{
    public function __construct(private EtiquetteService $etiquettes) {}

    /** Page d'impression : une page de la taille de l'étiquette, choix du modèle et des copies. */
    public function etiquettes(Request $request, string $type, int $sujet)
    {
        [$definition, $modele, $valeurs, $copies] = $this->preparer($request, $type, $sujet);
        $imprimante = Affectation::pour($definition['module'], "etiquette:{$type}", Poste::actuel());
        if (! $imprimante?->directe()) {
            $this->noter("etiquette:{$type}", $sujet, $copies * count($valeurs), $imprimante, 'Ouverte');
        }

        return view('impression::etiquettes', [
            'modele' => $modele, 'etiquettes' => array_map(fn (array $v) => $this->etiquettes->composer($modele, $v), $valeurs), 'copies' => $copies, 'logo' => $this->etiquettes->logo(),
            'titre' => $definition['titre'], 'modeles' => ModeleEtiquette::where('type', $type)->orderByDesc('defaut')->orderBy('nom')->get(['id', 'nom']),
            'imprimante' => $imprimante, 'envoi' => $imprimante?->directe() && $imprimante->mode === 'zpl' ? route('imprimer.etiquettes.envoyer', [$type, $sujet]) : null,
        ]);
    }

    public function envoyerEtiquettes(Request $request, Reseau $reseau, string $type, int $sujet)
    {
        [$definition, $modele, $valeurs, $copies] = $this->preparer($request, $type, $sujet);
        $imprimante = Affectation::pour($definition['module'], "etiquette:{$type}", Poste::actuel());
        if ($imprimante?->mode !== 'zpl') {
            throw ValidationException::withMessages(['imprimante' => 'Aucune étiqueteuse du réseau n\'est affectée à ce poste.']);
        }
        $reseau->envoyer($imprimante, implode('', array_map(fn (array $v) => $this->etiquettes->zpl($modele, $v, $imprimante->resolution, $copies), $valeurs)));
        $this->noter("etiquette:{$type}", $sujet, $copies * count($valeurs), $imprimante, 'Envoyée');

        return redirect()->back()->with('success', "Envoyé à {$imprimante->nom}.");
    }

    public function document(Request $request, string $type, int $sujet)
    {
        $definition = $this->definition($request, $type);
        $imprimante = Affectation::pour($definition['module'], "document:{$type}", Poste::actuel());

        return view('impression::document', [
            'titre' => $definition['titre'], 'url' => $definition['url']($sujet), 'imprimante' => $imprimante,
            'envoi' => $imprimante?->directe() && $imprimante->mode === 'pdf' ? route('imprimer.document.envoyer', [$type, $sujet]) : null,
        ]);
    }

    public function envoyerDocument(Request $request, Reseau $reseau, string $type, int $sujet)
    {
        $definition = $this->definition($request, $type);
        $imprimante = Affectation::pour($definition['module'], "document:{$type}", Poste::actuel());
        $copies = $request->validate(['copies' => 'nullable|integer|between:1,20'])['copies'] ?? 1;
        $contenu = (string) $definition['pdf']($sujet)->getContent();
        if ($imprimante?->mode !== 'pdf' || ! str_starts_with($contenu, '%PDF')) {
            throw ValidationException::withMessages(['imprimante' => $imprimante?->mode === 'pdf' ? 'Ce document n\'est pas encore prêt à imprimer.' : 'Aucune imprimante du réseau n\'est affectée à ce poste.']);
        }
        for ($i = 0; $i < $copies; $i++) {
            $reseau->envoyer($imprimante, $contenu);
        }
        $this->noter("document:{$type}", $sujet, $copies, $imprimante, 'Envoyée');
        if ($patient = isset($definition['patient']) ? $definition['patient']($sujet) : null) {
            Extensions::appeler('acces.tracer', $patient, 'Impression', $definition['titre'], $request->user()->name, $request->user());
        }

        return redirect()->back()->with('success', "Envoyé à {$imprimante->nom}.");
    }

    private function preparer(Request $request, string $type, int $sujet): array
    {
        $definition = $this->etiquettes->type($type);
        abort_unless($request->user()->can($definition['droit']), 403);
        $data = $request->validate(['modele' => 'nullable|integer', 'copies' => 'nullable|integer|between:1,50']);
        $modele = $this->etiquettes->modele($type, $data['modele'] ?? null);

        return [$definition, $modele, $definition['donnees']($sujet), (int) ($data['copies'] ?? $modele->copies)];
    }

    private function definition(Request $request, string $type): array
    {
        $definition = Extensions::appeler('documents')[$type] ?? abort(404);
        abort_unless($request->user()->can($definition['droit']), 403);

        return $definition;
    }

    private function noter(string $objet, int $sujet, int $copies, ?Imprimante $imprimante, string $statut): void
    {
        Impression::create(['objet' => $objet, 'sujet_id' => $sujet, 'copies' => $copies, 'imprimante_id' => $imprimante?->id, 'poste_id' => Poste::actuel()?->id, 'user_id' => auth()->id(), 'statut' => $statut]);
    }
}
