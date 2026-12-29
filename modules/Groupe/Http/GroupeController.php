<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Groupe\Http;

use App\Http\Controllers\Controller;
use App\Models\Proprietaite;
use App\Models\User;
use App\Support\Feuille;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Maatwebsite\Excel\Facades\Excel;
use Modules\Groupe\Models\Groupe;
use Modules\Groupe\Services\TableauGroupeService;

class GroupeController extends Controller
{
    /** Réservé aux personnes désignées par la plateforme pour ce groupe. */
    public function tableau(Request $request, TableauGroupeService $tableau)
    {
        $groupe = Groupe::find($request->user()->groupe_id) ?? abort(403);

        return $this->afficher($request, $tableau, $groupe);
    }

    public function show(Request $request, TableauGroupeService $tableau, Groupe $groupe)
    {
        return $this->afficher($request, $tableau, $groupe);
    }

    public function index()
    {
        return Inertia::render('Groupe/Gestion', [
            'groupes' => Groupe::with('hopitaux:id,nom_firme,groupe_id', 'directeurs:id,name,email,groupe_id')->orderBy('nom')->get()
                ->map(fn (Groupe $g) => ['id' => $g->id, 'nom' => $g->nom, 'hopitaux' => $g->hopitaux->map->only(['id', 'nom_firme']), 'directeurs' => $g->directeurs->map->only(['id', 'name', 'email'])]),
            'hopitaux' => Proprietaite::orderBy('nom_firme')->get()->map->only(['id', 'nom_firme', 'groupe_id']),
        ]);
    }

    public function store(Request $request)
    {
        $groupe = Groupe::create($request->validate(['nom' => 'required|string|max:255|unique:groupes,nom']));

        return redirect()->back()->with('success', "Groupe {$groupe->nom} créé.");
    }

    public function update(Request $request, Groupe $groupe)
    {
        $data = $request->validate([
            'nom' => ['required', 'string', 'max:255', Rule::unique('groupes', 'nom')->ignore($groupe)],
            'hopitaux' => 'present|array',
            'hopitaux.*' => 'integer|exists:proprietaites,id',
            'directeurs' => 'nullable|string|max:2000',
        ]);
        $adresses = array_values(array_unique(array_filter(preg_split('/[\s,;]+/', mb_strtolower((string) $data['directeurs'])))));
        $directeurs = User::whereIn(DB::raw('lower(email)'), $adresses)->get();
        if ($manquantes = array_diff($adresses, $directeurs->map(fn ($u) => mb_strtolower($u->email))->all())) {
            throw ValidationException::withMessages(['directeurs' => 'Aucun compte pour : ' . implode(', ', $manquantes) . '.']);
        }

        DB::transaction(function () use ($groupe, $data, $directeurs) {
            $groupe->update(['nom' => $data['nom']]);
            Proprietaite::where('groupe_id', $groupe->id)->update(['groupe_id' => null]);
            Proprietaite::whereIn('id', $data['hopitaux'])->update(['groupe_id' => $groupe->id]);
            User::where('groupe_id', $groupe->id)->update(['groupe_id' => null]);
            User::whereIn('id', $directeurs->pluck('id'))->update(['groupe_id' => $groupe->id]);
            activity()->performedOn($groupe)->withProperties(['hopitaux' => $data['hopitaux'], 'directeurs' => $directeurs->pluck('id')])->log('Composition du groupe modifiée');
        });

        return redirect()->back()->with('success', "Groupe {$groupe->nom} enregistré.");
    }

    public function destroy(Groupe $groupe)
    {
        $groupe->delete();

        return redirect()->back()->with('success', 'Groupe supprimé. Ses hôpitaux et leurs données ne changent pas.');
    }

    private function afficher(Request $request, TableauGroupeService $tableau, Groupe $groupe)
    {
        $mois = Carbon::createFromFormat('!Y-m', $request->validate(['mois' => 'nullable|date_format:Y-m'])['mois'] ?? now()->format('Y-m'));

        $donnees = $tableau->mois($groupe, $mois);
        if ($request->boolean('excel')) {
            return $this->excel($groupe, $donnees, $mois);
        }

        return Inertia::render('Groupe/Tableau', ['groupe' => $groupe->only(['id', 'nom']), 'mois' => $mois->format('Y-m'), 'tableau' => $donnees]);
    }

    /** Une ligne par hôpital : recettes par devise, lits et activité. */
    private function excel(Groupe $groupe, array $donnees, Carbon $mois)
    {
        $devises = ['facture' => array_keys($donnees['recettes']['facture']), 'encaisse' => array_keys($donnees['recettes']['encaisse'])];
        $activites = array_keys($donnees['total']);
        $titres = ['Hôpital', ...array_map(fn ($d) => "Facturé ({$d})", $devises['facture']), ...array_map(fn ($d) => "Encaissé ({$d})", $devises['encaisse']), 'Lits occupés (%)', ...$activites];
        $lignes = array_map(fn (array $h) => [
            $h['nom'], ...array_map(fn ($d) => $h['recettes']['facture'][$d] ?? 0, $devises['facture']), ...array_map(fn ($d) => $h['recettes']['encaisse'][$d] ?? 0, $devises['encaisse']),
            $h['occupation'], ...array_map(fn ($a) => $h['activite'][$a] ?? 0, $activites),
        ], $donnees['hopitaux']);
        activity()->performedOn($groupe)->log('Export Excel : tableau du groupe');

        return Excel::download(new Feuille($titres, $lignes), "groupe-{$mois->format('Y-m')}.xlsx");
    }
}
