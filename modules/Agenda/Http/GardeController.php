<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Agenda\Http;

use App\Support\Listes;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\Avis;
use App\Support\Tableau;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Modules\Agenda\Models\Garde;
use Modules\Agenda\Models\RendezVous;

class GardeController extends Controller
{
    /** Semaine demandée : qui travaille, qui est de garde, qui est absent. */
    public function index(Request $request)
    {
        $data = $request->validate(['semaine' => 'nullable|date']);
        $lundi = Carbon::parse($data['semaine'] ?? 'today')->startOfWeek(Carbon::MONDAY);
        $fin = $lundi->copy()->addWeek();

        $tout = $request->user()->can('PLANNING:READ');

        $gardes = Garde::with('user:id,name')->pendant($lundi, $fin)->when(! $tout, fn ($q) => $q->where('user_id', $request->user()->id))->orderBy('debut');
        if ($request->boolean('excel')) {
            return Tableau::de($gardes, 'PLANNING')->excel('planning', [
                'Agent' => 'user.name', 'Type' => 'type', 'Début' => 'debut', 'Fin' => 'fin', 'Note' => 'note', 'Validé' => fn ($g) => $g->valide_le !== null,
            ])->telecharger();
        }

        return Inertia::render('Gardes/Index', [
            'tout' => $tout,
            'lundi' => $lundi->toDateString(),
            'gardes' => $gardes->get(),
            'agents' => ! $request->user()->can('PLANNING:CREATE') ? [] : User::where('proprietaite_id', Tenant::id())->with('roles:id,name')->orderBy('name')->get(['id', 'name'])
                ->map(fn (User $u) => ['id' => $u->id, 'name' => $u->name, 'role' => $u->roles->first()?->name]),
            'types' => Listes::valeurs('agenda.gardes'),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'user_id' => ['required', 'integer', Tenant::exists('users', 'id', false)],
            'type' => ['required', Listes::regle('agenda.gardes')],
            'debut' => 'required|date',
            'fin' => 'required|date|after:debut',
            'note' => 'nullable|string|max:255',
            'semaines' => 'required|integer|min:1|max:12',
        ], [], ['debut' => 'début', 'semaines' => 'nombre de semaines']);

        $touches = DB::transaction(function () use ($data) {
            $touches = 0;
            for ($i = 0; $i < $data['semaines']; $i++) {
                $garde = Garde::create([
                    ...collect($data)->only(['user_id', 'type', 'note'])->all(),
                    'debut' => Carbon::parse($data['debut'])->addWeeks($i),
                    'fin' => Carbon::parse($data['fin'])->addWeeks($i),
                ]);
                if ($garde->type === Garde::ABSENCE) {
                    $touches += RendezVous::where('medecin_id', $garde->user_id)->whereIn('statut', ['Planifié', 'Confirmé'])
                        ->where('date_heure', '>=', $garde->debut)->where('date_heure', '<', $garde->fin)->count();
                }
            }

            return $touches;
        });

        return $touches
            ? redirect()->back()->with('warning', "Absence enregistrée. {$touches} rendez-vous prévu(s) pendant cette absence restent à déplacer.")
            : redirect()->back()->with('success', 'Planning enregistré.');
    }

    /** Le responsable valide la semaine : chaque personne est prévenue. */
    public function valider(Request $request)
    {
        $lundi = Carbon::parse($request->validate(['semaine' => 'required|date'])['semaine'])->startOfWeek(Carbon::MONDAY);
        $lignes = Garde::with('user')->pendant($lundi, $lundi->copy()->addWeek())->whereNull('valide_le')->get();
        Garde::whereIn('id', $lignes->modelKeys())->update(['valide_le' => now(), 'valide_par_id' => $request->user()->id]);
        Avis::envoyer($lignes->pluck('user'), 'Planning validé', "Votre planning de la semaine du {$lundi->format('d/m/Y')} est validé.", route('gardes.index', ['semaine' => $lundi->toDateString()], false));

        return redirect()->back()->with('success', $lignes->count().' ligne(s) validée(s).');
    }

    public function destroy(Garde $garde)
    {
        $garde->delete();

        return redirect()->back()->with('success', 'Ligne retirée du planning.');
    }
}
