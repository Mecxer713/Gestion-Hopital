<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Administration\Http;

use App\Http\Controllers\Controller;
use App\Models\OptionListe;
use App\Support\Feuille;
use App\Support\Listes;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Maatwebsite\Excel\Facades\Excel;
use Modules\Administration\Services\OptionsListe;

/** Listes de choix : chaque hôpital ajoute, masque et range les options proposées dans les formulaires. */
class ListeController extends Controller
{
    public function __construct(private Listes $listes) {}

    public function index(Request $request)
    {
        $listes = collect($this->listes->catalogue())->map(fn (array $l, string $code) => [
            'code' => $code, 'libelle' => $l['libelle'], 'aide' => $l['aide'], 'options' => $this->listes->options($code),
        ])->sortBy(fn (array $l) => Str::ascii($l['libelle']))->values();
        $peut = fn (string $action) => $request->user()->can("LISTES:{$action}");

        return Inertia::render('Listes/Index', [
            'listes' => $listes,
            'hopital' => Tenant::current()?->nom_firme,
            'excel' => $peut('EXPORT'),
            'import' => $peut('IMPORT') ? ['envoi' => route('listes.import'), 'modele' => route('listes.import.modele')] : null,
        ]);
    }

    public function store(Request $request, OptionsListe $options, string $liste)
    {
        $this->verifier($liste);
        $data = $request->validate($options->regles($liste));
        $this->listes->ajouter($liste, $data['valeur']);

        return redirect()->back()->with('success', "Option « {$data['valeur']} » ajoutée.");
    }

    /** Proposer, masquer ou déplacer une option. */
    public function update(Request $request, string $liste)
    {
        $this->verifier($liste);
        $data = $request->validate(['valeur' => 'required|string', 'actif' => 'required_without:sens|boolean', 'sens' => 'required_without:actif|in:monter,descendre']);
        $options = $this->listes->options($liste);
        $place = $options->search(fn (array $o) => $o['valeur'] === $data['valeur']);
        abort_if($place === false, 404);

        if (isset($data['sens'])) {
            $valeurs = $options->pluck('valeur')->all();
            $autre = $place + ($data['sens'] === 'monter' ? -1 : 1);
            if (isset($valeurs[$autre])) {
                [$valeurs[$place], $valeurs[$autre]] = [$valeurs[$autre], $valeurs[$place]];
                $this->listes->ranger($liste, $valeurs);
            }

            return redirect()->back();
        }
        if (! $data['actif']) {
            if ($options[$place]['fixe']) {
                throw ValidationException::withMessages(['valeur' => 'Le logiciel se sert de cette option : elle ne peut pas être masquée.']);
            }
            if ($options->where('actif', true)->count() <= 1) {
                throw ValidationException::withMessages(['valeur' => 'Gardez au moins une option dans la liste.']);
            }
        }
        $this->listes->activer($liste, $data['valeur'], (bool) $data['actif']);

        return redirect()->back()->with('success', $data['actif'] ? 'Option proposée à nouveau.' : 'Option masquée. Les fiches qui la portent la gardent.');
    }

    /** Seule une option ajoutée par l'hôpital se supprime ; une option de départ se masque. */
    public function destroy(Request $request, string $liste)
    {
        $this->verifier($liste);
        $option = OptionListe::where(['liste' => $liste, 'valeur' => $request->validate(['valeur' => 'required|string'])['valeur'], 'ajoutee' => true])->firstOrFail();
        $actives = $this->listes->options($liste)->where('actif', true);
        if ($actives->count() <= 1 && $actives->first()['valeur'] === $option->valeur) {
            throw ValidationException::withMessages(['valeur' => 'Gardez au moins une option dans la liste.']);
        }
        $option->delete();
        $this->listes->oublier();

        return redirect()->back()->with('success', 'Option supprimée. Les fiches qui la portent la gardent.');
    }

    public function export()
    {
        $lignes = [];
        foreach ($this->listes->catalogue() as $code => $l) {
            foreach ($this->listes->options($code) as $o) {
                $lignes[] = [$l['libelle'], $o['valeur'], $o['ajoutee'] ? 'Ajoutée' : 'De départ', $o['actif'] ? 'Oui' : 'Non'];
            }
        }
        activity()->log('Export Excel : listes de choix');

        return Excel::download(new Feuille(['Liste', 'Option', 'Origine', 'Proposée'], $lignes), 'listes-de-choix-' . now()->format('Y-m-d') . '.xlsx');
    }

    private function verifier(string $liste): void
    {
        abort_unless(isset($this->listes->catalogue()[$liste]), 404);
        abort_unless(Tenant::id(), 403, 'Choisissez d\'abord un hôpital.');
    }
}
