<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Agenda\Http;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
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

        return Inertia::render('Gardes/Index', [
            'lundi' => $lundi->toDateString(),
            'gardes' => Garde::with('user:id,name')->pendant($lundi, $fin)->orderBy('debut')->get(),
            'agents' => User::where('proprietaite_id', Tenant::id())->with('roles:id,name')->orderBy('name')->get(['id', 'name'])
                ->map(fn (User $u) => ['id' => $u->id, 'name' => $u->name, 'role' => $u->roles->first()?->name]),
            'types' => Garde::TYPES,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'user_id' => ['required', 'integer', Tenant::exists('users', 'id', false)],
            'type' => ['required', Rule::in(Garde::TYPES)],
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

    public function destroy(Garde $garde)
    {
        $garde->delete();

        return redirect()->back()->with('success', 'Ligne retirée du planning.');
    }
}
