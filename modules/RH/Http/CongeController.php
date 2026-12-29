<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\RH\Http;

use App\Droits\Droits;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\Avis;
use App\Support\Listes;
use App\Support\Tableau;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Modules\RH\Models\Conge;
use Modules\RH\Services\CongeService;

class CongeController extends Controller
{
    public function __construct(private CongeService $conges) {}

    public function index(Request $request)
    {
        $user = $request->user();
        $tous = $user->can('CONGES:READ');

        return Tableau::de(
            Conge::with('user:id,name', 'decidePar:id,name')->when(! $tous, fn ($q) => $q->where('user_id', $user->id))
                ->orderByRaw('case when statut = ? then 0 else 1 end', [Conge::DEMANDE])->latest('du')->latest('id'), 'CONGES')
            ->chercher($tous ? 'Personne ou motif' : 'Motif', ...($tous ? ['user.name'] : []), ...['motif'])
            ->choix('type', 'Type', Listes::toutes('rh.conges'))
            ->choix('statut', 'Statut', [Conge::DEMANDE, Conge::ACCORDE, Conge::REFUSE, Conge::ANNULE])
            ->dates('du', 'Premier jour')
            ->excel('conges', [
                'Personne' => 'user.name', 'Type' => 'type', 'Du' => 'du', 'Au' => 'au', 'Jours' => 'jours', 'Motif' => 'motif', 'Statut' => 'statut', 'Décidé par' => 'decidePar.name', 'Décidé le' => 'decide_le', 'Réponse' => 'reponse',
            ])
            ->rendre('Conges/Index', 'conges', fn () => [
                'solde' => $this->conges->solde($user),
                'types' => Listes::valeurs('rh.conges'),
                'personnes' => $tous ? User::where('proprietaite_id', Tenant::id())->orderBy('name')->get(['id', 'name'])->map(fn ($u) => ['value' => $u->id, 'label' => $u->name]) : [],
                'moi' => $user->id,
            ], 20);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'user_id' => ['nullable', 'integer', Tenant::exists('users', 'id', false)],
            'type' => ['required', Listes::regle('rh.conges')],
            'du' => 'required|date',
            'au' => 'required|date|after_or_equal:du',
            'motif' => 'nullable|string|max:500',
        ], [], ['du' => 'premier jour', 'au' => 'dernier jour']);
        $user = $request->user();
        // Les ressources humaines saisissent aussi pour un autre, par exemple un arrêt maladie.
        $personne = $user->can('CONGES:READ') ? ($data['user_id'] ?? $user->id) : $user->id;
        if (Conge::where('user_id', $personne)->whereIn('statut', [Conge::DEMANDE, Conge::ACCORDE])->where('du', '<=', $data['au'])->where('au', '>=', $data['du'])->exists()) {
            throw ValidationException::withMessages(['du' => 'Un autre congé couvre déjà une partie de ces jours.']);
        }
        $conge = Conge::create([...$data, 'user_id' => $personne, 'statut' => Conge::DEMANDE]);
        Avis::envoyer(app(Droits::class)->personnes('CONGES:VALIDATE', $conge->proprietaite_id)->where('id', '!=', $personne),
            'Demande de congé', "{$conge->user->name}, {$conge->jours} jour(s) à partir du {$conge->du->format('d/m/Y')}", route('conges.index', [], false));

        return redirect()->back()->with('success', 'Demande de congé envoyée.');
    }

    public function decider(Request $request, Conge $conge)
    {
        $data = $request->validate(['accorde' => 'required|boolean', 'reponse' => 'required_if:accorde,false,0|nullable|string|max:500'], ['reponse.required_if' => 'Dites pourquoi la demande est refusée.']);
        $aReprendre = $this->conges->decider($conge, (bool) $data['accorde'], $data['reponse'] ?? null, $request->user());
        if ($aReprendre) {
            return redirect()->back()->with('warning', 'Congé accordé. À replanifier pendant cette absence : '.collect($aReprendre)->map(fn ($n, $quoi) => "{$n} {$quoi}")->join(', ').'.');
        }

        return redirect()->back()->with('success', $data['accorde'] ? 'Congé accordé. L\'absence est au planning.' : 'Demande refusée.');
    }

    public function annuler(Request $request, Conge $conge)
    {
        abort_unless($conge->user_id === $request->user()->id || $request->user()->can('CONGES:VALIDATE'), 403);
        $this->conges->annuler($conge);

        return redirect()->back()->with('success', 'Congé annulé.');
    }
}
