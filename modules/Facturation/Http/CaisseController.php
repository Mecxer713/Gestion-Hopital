<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Facturation\Http;

use App\Http\Controllers\Controller;
use App\Support\Devise;
use App\Support\Tableau;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Modules\Facturation\Models\SessionCaisse;
use Modules\Facturation\Models\TauxChange;
use Modules\Facturation\Services\CaisseService;

class CaisseController extends Controller
{
    public function __construct(private CaisseService $caisse) {}

    public function index(Request $request)
    {
        $user = $request->user();
        $responsable = $user->can('CAISSE:VALIDATE');
        $montants = fn (string $champ) => fn ($s) => collect($champ === 'fonds' || $s->fermee_le ? $s->{$champ} : [])->map(fn ($montant, $devise) => "{$montant} {$devise}")->join(', ');

        return Tableau::de(SessionCaisse::with('user:id,name')->when(! $responsable, fn ($q) => $q->where('user_id', $user->id))->latest('ouverte_le')->latest('id'), 'CAISSE')
            ->chercher($responsable ? 'Agent ou remarque' : 'Remarque', ...($responsable ? ['user.name'] : []), ...['note'])
            ->choix('etat', 'État', ['ouverte' => 'En cours', 'fermee' => 'Clôturée'], fn ($q, $etat) => $q->whereNull('fermee_le', not: $etat === 'fermee'))
            ->dates('ouverte_le', 'Ouverture')
            ->excel('caisses', [
                'Agent' => 'user.name', 'Ouverture' => 'ouverte_le', 'Clôture' => 'fermee_le', 'Fonds' => $montants('fonds'), 'Attendu' => $montants('attendu'),
                'Compté' => $montants('compte'), 'Écart' => $montants('ecart'), 'Remarque' => 'note',
            ])
            ->rendre('Caisse/Index', 'historique', function () use ($user, $responsable) {
                $session = $this->caisse->courante($user);

                return [
                    'devises' => Devise::autorisees(Tenant::current()),
                    // Le montant attendu n'est pas montré à l'agent avant qu'il ait compté.
                    'session' => $session ? [
                        ...$session->only(['id', 'fonds']),
                        'ouverte_le' => $session->ouverte_le->format('Y-m-d H:i'),
                        'encaissements' => $session->paiements()->valides()->count(),
                        'devises' => array_keys($this->caisse->attendu($session)),
                    ] : null,
                    'responsable' => $responsable,
                    'taux' => TauxChange::latest('id')->limit(100)->get()->unique(fn ($t) => collect([$t->de, $t->vers])->sort()->join('-'))->values(),
                ];
            }, 20);
    }

    public function ouvrir(Request $request)
    {
        $data = $request->validate($this->regles('fonds'));
        $this->caisse->ouvrir($request->user(), Tenant::id(), $data['fonds'] ?? []);

        return redirect()->back()->with('success', 'Caisse ouverte.');
    }

    public function fermer(Request $request)
    {
        $session = $this->caisse->courante($request->user());
        if (! $session) {
            return redirect()->back()->with('error', 'Aucune caisse ouverte.');
        }

        $data = $request->validate([...$this->regles('compte'), 'note' => 'nullable|string|max:1000']);
        $session = $this->caisse->fermer($session, $data['compte'] ?? [], $data['note'] ?? null);

        return redirect()->back()->with('success', array_filter($session->ecart)
            ? 'Caisse clôturée avec un écart, enregistré dans l\'historique.'
            : 'Caisse clôturée, sans écart.');
    }

    /** Le nouveau taux vaut pour les paiements à venir ; les anciens gardent le leur. */
    public function taux(Request $request)
    {
        $devises = Devise::autorisees(Tenant::current());
        TauxChange::create([...$request->validate([
            'de' => ['required', Rule::in($devises)],
            'vers' => ['required', 'different:de', Rule::in($devises)],
            'taux' => 'required|numeric|min:0.0001|max:9999999',
        ], ['vers.different' => 'Choisissez deux devises différentes.']), 'user_id' => $request->user()->id]);

        return redirect()->back()->with('success', 'Taux de change enregistré.');
    }

    private function regles(string $champ): array
    {
        $devises = Devise::autorisees(Tenant::current());

        return [
            $champ => 'nullable|array:' . implode(',', $devises),
            ...Arr::mapWithKeys($devises, fn ($d) => ["{$champ}.{$d}" => 'nullable|numeric|min:0|max:9999999999']),
        ];
    }
}
