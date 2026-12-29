<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Transferts\Http;

use App\Http\Controllers\Controller;
use App\Models\Proprietaite;
use App\Modules\Extensions;
use App\Support\Tableau;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Modules\Patients\Models\Patient;
use Modules\Transferts\Models\Transfert;
use Modules\Transferts\Services\TransfertService;

class TransfertController extends Controller
{
    public function __construct(private TransfertService $transferts) {}

    public function index(Request $request)
    {
        $sens = $request->validate(['sens' => ['nullable', Rule::in(['recus', 'envoyes'])]])['sens'] ?? 'recus';
        $hopital = fn (Transfert $t) => $sens === 'recus' ? $t->proprietaite->nom_firme : $t->destination->nom_firme;

        return Tableau::de(
            Transfert::with('proprietaite:id,nom_firme', 'destination:id,nom_firme')->where($sens === 'recus' ? 'destination_id' : 'proprietaite_id', Tenant::id())
                ->orderByRaw("case when statut = 'Envoyé' then 0 else 1 end")->latest('id'), 'TRANSFERTS')
            // Le nom du patient est chiffré dans le dossier envoyé : il ne se cherche pas.
            ->chercher('Hôpital, service ou médecin', $sens === 'recus' ? 'proprietaite.nom_firme' : 'destination.nom_firme', 'service', 'medecin')
            ->choix('statut', 'Statut', [Transfert::ENVOYE, Transfert::ACCEPTE, Transfert::REFUSE, Transfert::ANNULE])
            ->dates('created_at', 'Envoyé')
            ->excel('transferts', [
                'Date' => 'created_at', 'Patient' => fn ($t) => $t->dossier['identite']['nom_pat'] ?? '', $sens === 'recus' ? 'Envoyé par' : 'Destination' => $hopital, 'Service' => 'service',
                'Médecin' => 'medecin', 'Motif' => 'motif', 'Urgent' => 'urgent', 'Statut' => 'statut', 'Réponse le' => 'repondu_le',
            ])
            ->rendre('Transferts/Index', 'transferts', ['sens' => $sens], 20, fn (Transfert $t) => [
                ...$t->only(['id', 'statut', 'urgent', 'service', 'medecin']), 'date' => $t->created_at->format('Y-m-d H:i'),
                'patient' => $t->dossier['identite']['nom_pat'] ?? '', 'hopital' => $hopital($t),
            ]);
    }

    public function create(Request $request, Patient $patient)
    {
        return Inertia::render('Transferts/Create', [
            'patient' => $patient->only(['id', 'nom_pat', 'num_dossier']),
            'accord' => $patient->consent('Partage'),
            'hopitaux' => Proprietaite::whereKeyNot($patient->proprietaite_id)->orderBy('nom_firme')->get(['id', 'nom_firme', 'adresse'])->map->only(['id', 'nom_firme', 'adresse']),
            'rubriques' => $this->transferts->rubriques($patient, $request->user()),
            'bases' => [Transfert::ACCORD, Transfert::VITAL],
        ]);
    }

    public function store(Request $request, Patient $patient)
    {
        $data = $request->validate([
            'destination_id' => ['required', 'integer', Rule::exists('proprietaites', 'id')->whereNot('id', $patient->proprietaite_id)],
            'service' => 'nullable|string|max:255',
            'motif' => 'required|string|max:5000',
            'urgent' => 'boolean',
            'base_accord' => ['required', Rule::in([Transfert::ACCORD, Transfert::VITAL])],
            'rubriques' => 'present|array',
            'rubriques.*' => ['string', Rule::in(array_keys($this->transferts->rubriques($patient, $request->user())))],
        ], [], ['destination_id' => 'hôpital de destination']);
        $rubriques = $data['rubriques'];
        unset($data['rubriques']);
        $transfert = $this->transferts->envoyer($patient, [...$data, 'medecin' => $request->user()->name], $rubriques, $request->user());

        return redirect()->route('transferts.show', $transfert)->with('success', 'Dossier envoyé.');
    }

    public function show(Request $request, Transfert $transfert)
    {
        $recu = $transfert->recuIci();
        // Le dossier de destination est suivi ici ; celui de départ l'est comme toute page du patient.
        if ($recu && $transfert->patient_destination_id && $patient = Patient::withTrashed()->find($transfert->patient_destination_id)) {
            Extensions::appeler('acces.tracer', $patient, 'Consultation', 'Transfert', $request->user()->name, $request->user());
        }

        return Inertia::render('Transferts/Show', [
            'transfert' => $transfert->load('proprietaite:id,nom_firme,telephone', 'destination:id,nom_firme,telephone')->makeVisible('dossier'),
            'recu' => $recu,
            'medecin' => $request->user()->can('TRANSFERTS:VALIDATE'),
            'ressemblants' => $recu && $transfert->statut === Transfert::ENVOYE ? $this->transferts->ressemblants($transfert) : [],
        ]);
    }

    public function accepter(Request $request, Transfert $transfert)
    {
        abort_unless($transfert->recuIci(), 403);
        $data = $request->validate(['patient_id' => ['nullable', 'integer', Tenant::exists('patients')], 'reponse' => 'nullable|string|max:2000']);
        $transfert = $this->transferts->accepter($transfert, $data['patient_id'] ?? null, $data['reponse'] ?? null, $request->user());

        return redirect()->route('patients.show', $transfert->patient_destination_id)->with('success', 'Transfert accepté. Le dossier reçu est dans la rubrique Transferts.');
    }

    public function refuser(Request $request, Transfert $transfert)
    {
        abort_unless($transfert->recuIci(), 403);
        $this->transferts->refuser($transfert, $request->validate(['reponse' => 'required|string|max:2000'])['reponse'], $request->user());

        return redirect()->route('transferts.index')->with('success', 'Transfert refusé, l\'hôpital d\'origine voit votre réponse.');
    }

    public function annuler(Transfert $transfert)
    {
        abort_if($transfert->recuIci(), 403);
        $this->transferts->annuler($transfert);

        return redirect()->back()->with('success', 'Envoi annulé. L\'autre hôpital ne voit plus ce dossier.');
    }
}
