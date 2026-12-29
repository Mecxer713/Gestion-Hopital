<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Logistique\Http;

use App\Droits\Droits;
use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Notifications\Avis;
use App\Support\Numero;
use App\Support\Tableau;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Logistique\Models\DemandeMateriel;
use Modules\Stock\Models\Produit;
use Modules\Stock\Services\StockService;

class DemandeMaterielController extends Controller
{
    public function index()
    {
        return Tableau::de(
            DemandeMateriel::with('service:id,nom', 'user:id,name', 'produits:id,designation_prod,unite_mesure,quantite')
                ->orderByRaw('case when statut = ? then 0 else 1 end', [DemandeMateriel::EN_ATTENTE])->latest('id'), 'DEMANDES_MATERIEL')
            ->chercher('Numéro, article ou demandeur', 'numero', 'produits.designation_prod', 'user.name')
            ->choix('statut', 'Statut', [DemandeMateriel::EN_ATTENTE, DemandeMateriel::SERVIE, DemandeMateriel::PARTIELLE, DemandeMateriel::REFUSEE])
            ->choix('service', 'Service', Service::choix(), 'service_id')
            ->dates('created_at', 'Demandé')
            ->excel('demandes-consommables', [
                'Numéro' => 'numero', 'Date' => 'created_at', 'Service' => 'service.nom', 'Demandeur' => 'user.name',
                'Articles' => fn ($d) => $d->produits->map(fn ($p) => "{$p->designation_prod} : {$p->pivot->demandee} demandé(s), " . (int) $p->pivot->servie . ' servi(s)')->join(' ; '),
                'Statut' => 'statut', 'Note' => 'note', 'Réponse' => 'reponse', 'Traitée le' => 'traitee_le',
            ])
            ->rendre('DemandesMateriel/Index', 'demandes', fn () => [
                'services' => Service::choix(),
                // Un médicament se délivre sur ordonnance ; un service demande des consommables et des réactifs.
                'produits' => Produit::where('nature', '!=', 'Médicament')->orderBy('designation_prod')->get(['id', 'designation_prod', 'quantite', 'unite_mesure'])
                    ->map(fn ($p) => ['value' => $p->id, 'label' => "{$p->designation_prod} ({$p->quantite} {$p->unite_mesure} en stock)"]),
            ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'service_id' => ['nullable', 'integer', Tenant::exists('services')],
            'note' => 'nullable|string|max:500',
            'lignes' => 'required|array|min:1|max:50',
            'lignes.*.produit_id' => ['required', 'integer', 'distinct', Tenant::exists('produits')->whereNot('nature', 'Médicament')],
            'lignes.*.quantite' => 'required|integer|min:1|max:100000',
        ], [], ['lignes.*.produit_id' => 'article', 'lignes.*.quantite' => 'quantité']);
        $demande = DB::transaction(function () use ($data, $request) {
            $demande = DemandeMateriel::create([
                'service_id' => $data['service_id'] ?? null, 'note' => $data['note'] ?? null, 'user_id' => $request->user()->id, 'statut' => DemandeMateriel::EN_ATTENTE,
                'numero' => Numero::suivant(Tenant::id(), 'materiel', 'MAT', 'demandes_materiel', 'numero'),
            ]);
            $demande->produits()->attach(collect($data['lignes'])->mapWithKeys(fn ($l) => [$l['produit_id'] => ['demandee' => $l['quantite']]]));

            return $demande;
        });

        Avis::envoyer(app(Droits::class)->personnes('DEMANDES_MATERIEL:VALIDATE', $demande->proprietaite_id)->where('id', '!=', $demande->user_id),
            'Demande de consommables', "{$demande->numero}, ".($demande->service?->nom ?? $request->user()->name), route('demandes-materiel.index', absolute: false));

        return redirect()->back()->with('success', "Demande {$demande->numero} envoyée.");
    }

    /** Sert tout ou partie, ou refuse. Chaque sortie passe par les lots du stock. */
    public function traiter(Request $request, DemandeMateriel $demande, StockService $stock)
    {
        $data = $request->validate([
            'refuser' => 'boolean',
            'reponse' => 'required_if:refuser,true,1|nullable|string|max:500',
            'servies' => 'array', 'servies.*' => 'nullable|integer|min:0',
        ], ['reponse.required_if' => 'Dites pourquoi la demande est refusée.']);
        $refus = (bool) ($data['refuser'] ?? false);

        $statut = DB::transaction(function () use ($data, $demande, $stock, $refus, $request) {
            if (DemandeMateriel::lockForUpdate()->find($demande->id)->statut !== DemandeMateriel::EN_ATTENTE) {
                throw ValidationException::withMessages(['demande' => 'Cette demande est déjà traitée.']);
            }
            $complet = true;
            $total = 0;
            foreach ($refus ? [] : $demande->produits as $produit) {
                $servie = min((int) ($data['servies'][$produit->id] ?? 0), $produit->pivot->demandee);
                if ($servie > 0) {
                    $stock->sortir($produit, $servie, "Demande {$demande->numero}".($demande->service ? ", {$demande->service->nom}" : ''));
                    $demande->produits()->updateExistingPivot($produit->id, ['servie' => $servie]);
                }
                $total += $servie;
                $complet = $complet && $servie === $produit->pivot->demandee;
            }
            if (! $refus && $total === 0) {
                throw ValidationException::withMessages(['demande' => 'Indiquez au moins une quantité servie, ou refusez la demande.']);
            }
            $statut = $refus ? DemandeMateriel::REFUSEE : ($complet ? DemandeMateriel::SERVIE : DemandeMateriel::PARTIELLE);
            $demande->update(['statut' => $statut, 'reponse' => $data['reponse'] ?? null, 'traitee_par_id' => $request->user()->id, 'traitee_le' => now()]);

            return $statut;
        });
        if ($demande->user_id !== $request->user()->id) {
            Avis::envoyer($demande->user, "Demande {$demande->numero} : ".mb_strtolower($statut), (string) $demande->reponse, route('demandes-materiel.index', absolute: false));
        }

        return redirect()->back()->with('success', "Demande {$demande->numero} : ".mb_strtolower($statut).'.');
    }
}
