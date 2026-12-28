<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Assurances\Http;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Modules\Assurances\Models\ConnexionPayeur;
use Modules\Assurances\Models\PriseEnCharge;
use Modules\Assurances\Models\Rejet;
use Modules\Assurances\Models\Transmission;
use Modules\Assurances\Services\TransmissionService;
use Modules\Facturation\Models\FacturePayeur;
use Modules\Facturation\Models\ReleveEntreprise;
use Modules\Facturation\Services\FacturationService;
use Modules\Patients\Models\Entreprise;

class TransmissionController extends Controller
{
    public function __construct(private TransmissionService $transmissions) {}

    /** Suivi des remboursements : ce que chaque payeur doit, depuis quand, et ce qu'il refuse. */
    public function index(Request $request)
    {
        $releves = ReleveEntreprise::with('entreprise:id,nom_entrep')->withCount('lignes as factures_count')->where('statut', 'Émis')->oldest('periode')->get();
        $envois = Transmission::whereIn('releve_entreprise_id', $releves->modelKeys())->latest('id')->get()->groupBy('releve_entreprise_id');

        return Inertia::render('Assurances/Index', [
            'releves' => $releves->map(fn (ReleveEntreprise $r) => [
                ...$r->only(['id', 'num_releve', 'montant', 'devise', 'factures_count']), 'payeur' => $r->entreprise?->nom_entrep, 'periode' => $r->periode->format('m/Y'),
                'jours' => (int) $r->created_at->diffInDays(now()), 'envoi' => $envois->get($r->id)?->first()?->only(['statut', 'canal', 'created_at']),
            ]),
            'totaux' => $releves->groupBy('devise')->map->sum('montant'),
            'a_relever' => FacturePayeur::whereNull('releve_entreprise_id')->join('factures', 'factures.id', '=', 'facture_payeurs.facture_id')
                ->where('factures.proprietaite_id', \App\Support\Tenant::id())->whereNull('factures.deleted_at')->where('factures.statut', '!=', 'Annulée')
                ->selectRaw('facture_payeurs.entreprise_id, factures.devise, sum(facture_payeurs.montant) as montant')->groupBy('facture_payeurs.entreprise_id', 'factures.devise')
                ->with('entreprise:id,nom_entrep')->get()->filter(fn ($l) => $l->montant > 0)->map(fn ($l) => ['id' => $l->entreprise_id, 'payeur' => $l->entreprise?->nom_entrep, 'montant' => $l->montant, 'devise' => $l->devise])->values(),
            'rejets' => Rejet::with('facture:id,num_facture,nom_patient', 'releve.entreprise:id,nom_entrep')->whereIn('statut', [Rejet::A_TRAITER, Rejet::CONTESTE])->oldest('id')->get(),
            'accords' => PriseEnCharge::with('entreprise:id,nom_entrep', 'patient:id,nom_pat')->where('statut', PriseEnCharge::DEMANDE)->oldest('id')->limit(50)->get(),
            'connexions' => $request->user()->can('TRANSMISSIONS:CONFIGURE') ? Entreprise::where('actif', true)->orderBy('nom_entrep')->get(['id', 'nom_entrep'])->map(fn ($e) => [
                'id' => $e->id, 'nom' => $e->nom_entrep, 'connexion' => ConnexionPayeur::where('entreprise_id', $e->id)->first()?->only(['url', 'actif']),
            ]) : [],
        ]);
    }

    public function show(ReleveEntreprise $releve)
    {
        return Inertia::render('Assurances/Releve', [
            'releve' => [...$releve->only(['id', 'num_releve', 'montant', 'devise', 'statut']), 'payeur' => $releve->entreprise->nom_entrep, 'periode' => $releve->periode->format('m/Y')],
            'lignes' => $releve->lignes()->with('facture:id,num_facture,date_facture,nom_patient')->get(),
            'envois' => Transmission::with('user:id,name')->where('releve_entreprise_id', $releve->id)->latest('id')->get(),
            'rejets' => Rejet::with('facture:id,num_facture,nom_patient')->where('releve_entreprise_id', $releve->id)->latest('id')->get(),
            'connecte' => ConnexionPayeur::where(['entreprise_id' => $releve->entreprise_id, 'actif' => true])->exists(),
        ]);
    }

    public function fichier(ReleveEntreprise $releve, string $format)
    {
        $contenu = $format === 'csv' ? $this->transmissions->csv($releve) : json_encode($this->transmissions->contenu($releve), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

        return response($contenu, 200, ['Content-Type' => $format === 'csv' ? 'text/csv; charset=UTF-8' : 'application/json', 'Content-Disposition' => "attachment; filename=\"{$releve->num_releve}.{$format}\""]);
    }

    public function transmettre(Request $request, ReleveEntreprise $releve)
    {
        $data = $request->validate(['canal' => 'required|in:Connexion,Fichier', 'reference' => 'nullable|string|max:100']);
        if ($data['canal'] === 'Fichier') {
            $this->transmissions->noter($releve, 'Fichier', ['statut' => Transmission::ENVOYEE, 'reference' => $data['reference'] ?? null]);

            return redirect()->back()->with('success', 'Envoi noté.');
        }
        $connexion = ConnexionPayeur::where(['entreprise_id' => $releve->entreprise_id, 'actif' => true])->firstOrFail();
        $envoi = $this->transmissions->envoyer($releve, $connexion);

        return $envoi->statut === Transmission::ENVOYEE ? redirect()->back()->with('success', 'Relevé transmis au payeur.') : redirect()->back()->with('error', $envoi->message);
    }

    public function rejeter(Request $request, ReleveEntreprise $releve)
    {
        $data = $request->validate(['ligne_id' => 'required|integer', 'motif' => 'required|string|max:500']);
        $ligne = $releve->lignes()->with('facture')->findOrFail($data['ligne_id']);
        if ($releve->statut !== 'Émis' || $ligne->montant <= 0 || Rejet::where('facture_payeur_id', $ligne->id)->whereIn('statut', [Rejet::A_TRAITER, Rejet::CONTESTE])->exists()) {
            throw ValidationException::withMessages(['motif' => 'Le relevé est déjà réglé, ou cette facture a déjà un rejet en cours.']);
        }
        Rejet::create([
            'proprietaite_id' => $releve->proprietaite_id, 'releve_entreprise_id' => $releve->id, 'facture_id' => $ligne->facture_id, 'facture_payeur_id' => $ligne->id,
            'montant' => $ligne->montant, 'devise' => $releve->devise, 'motif' => $data['motif'], 'user_id' => $request->user()->id, 'statut' => Rejet::A_TRAITER,
        ]);

        return redirect()->back()->with('success', 'Rejet enregistré. Contestez-le, ou refacturez cette part au patient.');
    }

    public function resoudre(Request $request, Rejet $rejet, FacturationService $facturation)
    {
        $data = $request->validate(['statut' => ['required', Rule::in([Rejet::CONTESTE, Rejet::ACCEPTE, Rejet::PATIENT])], 'note' => 'nullable|string|max:500']);
        DB::transaction(function () use ($rejet, $data, $facturation) {
            if (! in_array(Rejet::lockForUpdate()->find($rejet->id)->statut, [Rejet::A_TRAITER, Rejet::CONTESTE], true)) {
                throw ValidationException::withMessages(['rejet' => 'Ce rejet est déjà réglé.']);
            }
            if ($data['statut'] === Rejet::PATIENT) {
                $facturation->reprendrePart(FacturePayeur::findOrFail($rejet->facture_payeur_id));
                $data['facture_payeur_id'] = null;
            }
            $rejet->update($data);
        });

        return redirect()->back()->with('success', $data['statut'] === Rejet::PATIENT ? 'La part refusée est maintenant due par le patient. Le relevé est diminué.' : 'Rejet mis à jour.');
    }

    public function connecter(Request $request, Entreprise $entreprise)
    {
        $data = $request->validate(['url' => 'required|url:https|max:500', 'jeton' => 'nullable|string|max:2000', 'actif' => 'required|boolean'], [], ['url' => 'adresse']);
        $this->transmissions->adresse($data['url']);
        // Un jeton laissé vide garde celui déjà enregistré.
        ConnexionPayeur::updateOrCreate(['proprietaite_id' => $entreprise->proprietaite_id, 'entreprise_id' => $entreprise->id], array_filter($data, fn ($v) => $v !== null && $v !== ''));

        return redirect()->back()->with('success', "Connexion de {$entreprise->nom_entrep} enregistrée.");
    }
}
