<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Imagerie\Http;

use App\Droits\Droits;
use App\Http\Controllers\Controller;
use App\Notifications\Avis;
use App\Support\Acte;
use App\Support\Disponibilite;
use App\Support\Listes;
use App\Support\Numero;
use App\Support\Tableau;
use App\Support\Tenant;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Modules\Imagerie\Models\DemandeImagerie;
use Modules\Imagerie\Services\ImageService;
use Modules\Patients\Models\Patient;

class ImagerieController extends Controller
{
    public function __construct(private ImageService $images) {}

    public function index()
    {
        // Les urgences non interprétées d'abord.
        return Tableau::de(DemandeImagerie::with('patient:id,nom_pat,num_dossier')->withCount('images')->orderByRaw("case when urgent and statut <> 'Interprété' then 0 else 1 end")->latest('id'), 'IMAGERIE')
            ->chercher('Patient ou numéro', 'num_demande', 'patient.nom_pat', 'patient.num_dossier')
            ->choix('modalite', 'Examen', Listes::toutes('imagerie.modalites'))
            ->choix('statut', 'Statut', [DemandeImagerie::DEMANDE, DemandeImagerie::REALISE, DemandeImagerie::INTERPRETE])
            ->dates('created_at', 'Demandé')
            ->excel('imagerie', [
                'N° demande' => 'num_demande', 'Demandé le' => 'created_at', 'Dossier' => 'patient.num_dossier', 'Patient' => 'patient.nom_pat', 'Examen' => 'modalite', 'Région' => 'region',
                'Indication' => 'indication', 'Urgent' => 'urgent', 'Prescripteur' => 'prescripteur', 'Réalisé le' => 'realise_le', 'Interprété le' => 'interprete_le', 'Statut' => 'statut',
            ])
            ->rendre('Imagerie/Index', 'demandes', par: 20);
    }

    public function create(Request $request)
    {
        $patient = $request->filled('patient') ? Patient::find($request->integer('patient')) : null;

        return Inertia::render('Imagerie/Create', [
            'patient' => $patient?->only(['id', 'nom_pat', 'num_dossier']),
            'modalites' => Listes::valeurs('imagerie.modalites'),
            'prescripteur' => $request->user()->hasRole('Médecin') ? $request->user()->name : '',
        ]);
    }

    public function store(Request $request)
    {
        $demande = DemandeImagerie::create([
            ...$request->validate([
                'patient_id' => ['required', 'integer', Tenant::exists('patients')],
                'modalite' => ['required', Listes::regle('imagerie.modalites')],
                'region' => 'required|string|max:255',
                'indication' => 'required|string|max:2000',
                'prescripteur' => 'required|string|max:255',
                'urgent' => 'boolean',
            ]),
            'prescripteur_id' => $request->user()->id,
            'num_demande' => Numero::suivant(Tenant::id(), 'imagerie', 'IMG', 'demandes_imagerie', 'num_demande'),
        ]);

        Avis::envoyer(app(Droits::class)->personnes('IMAGERIE:SCHEDULE'), 'Nouvelle demande d\'imagerie', "{$demande->num_demande}, {$demande->modalite}", route('imagerie.show', $demande, false), (bool) $demande->urgent);

        return redirect()->route('imagerie.show', $demande)->with('success', "Demande {$demande->num_demande} enregistrée.");
    }

    public function show(Request $request, DemandeImagerie $demande)
    {
        return Inertia::render('Imagerie/Show', [
            'demande' => $demande->load('patient:id,nom_pat,num_dossier', 'images', 'interprete:id,name', 'validePar:id,name', 'avenants'),
            'taille_max' => config('imagerie.taille_max'),
        ]);
    }

    public function ajouterImages(Request $request, DemandeImagerie $demande)
    {
        $request->validate([
            'fichiers' => 'required|array|min:1|max:20',
            'fichiers.*' => 'file|max:' . config('imagerie.taille_max') * 1024,
        ], [], ['fichiers.*' => 'fichier']);
        $this->exigerNonInterprete($demande);
        $this->images->ajouter($demande, $request->file('fichiers'), $request->user());

        return redirect()->back()->with('success', 'Images ajoutées.');
    }

    public function image(Request $request, DemandeImagerie $demande, int $image)
    {
        $image = $demande->images()->findOrFail($image);
        $disque = Storage::disk('local');
        abort_unless($disque->exists($image->chemin), 404);

        return $image->type === 'dicom' || $request->boolean('telecharger')
            ? $disque->download($image->chemin, $image->nom)
            : $disque->response($image->chemin, $image->nom, ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function retirerImage(DemandeImagerie $demande, int $image)
    {
        $this->exigerNonInterprete($demande);
        $this->images->retirer($demande->images()->findOrFail($image));

        return redirect()->back()->with('success', 'Image retirée.');
    }

    /** Signe le compte rendu : il ne change plus ensuite. */
    public function interpreter(Request $request, DemandeImagerie $demande)
    {
        $data = $request->validate(['compte_rendu' => 'required|string|max:20000', 'conclusion' => 'required|string|max:5000']);
        $demande->valider($request->user(), [
            ...$data, 'statut' => DemandeImagerie::INTERPRETE, 'realise_le' => $demande->realise_le ?? now(),
            'interprete_par_id' => $request->user()->id, 'interprete_le' => now(),
        ]);

        Acte::realise($demande, $demande->patient_id, ["imagerie:{$demande->modalite}", 'imagerie'], "{$demande->modalite}, {$demande->region}", 'Imagerie');
        Avis::envoyer($demande->prescripteurCompte, 'Compte rendu d\'imagerie disponible', "{$demande->num_demande}, {$demande->modalite}", route('imagerie.show', $demande, false), (bool) $demande->urgent);

        return redirect()->back()->with('success', 'Compte rendu signé. Le prescripteur est prévenu.');
    }

    public function avenant(Request $request, DemandeImagerie $demande)
    {
        $demande->ajouterAvenant($request->user(), ...$request->validate(['motif' => 'required|string|max:255', 'texte' => 'required|string|max:10000']));
        Avis::envoyer($demande->prescripteurCompte, 'Compte rendu rectifié', "{$demande->num_demande} : un avenant a été ajouté.", route('imagerie.show', $demande, false), true);

        return redirect()->back()->with('success', 'Avenant ajouté, le prescripteur est prévenu.');
    }

    /** Réserve la salle : deux examens ne peuvent pas s'y chevaucher. */
    public function planifier(Request $request, DemandeImagerie $demande)
    {
        $data = $request->validate(['planifie_le' => 'required|date', 'duree' => 'required|integer|min:5|max:480', 'salle' => 'required|string|max:60'], [], ['planifie_le' => 'date', 'duree' => 'durée']);
        $debut = Carbon::parse($data['planifie_le']);
        Disponibilite::exiger('planifie_le', null, $data['salle'], $debut, $debut->copy()->addMinutes((int) $data['duree']), ['imagerie', $demande->id]);
        $demande->update($data);

        return redirect()->back()->with('success', 'Examen planifié.');
    }

    public function destroy(DemandeImagerie $demande)
    {
        if ($demande->statut !== DemandeImagerie::DEMANDE) {
            return redirect()->back()->with('error', 'Un examen réalisé reste dans le dossier du patient.');
        }
        $demande->delete();

        return redirect()->route('imagerie.index')->with('success', 'Demande supprimée.');
    }

    public function pdf(DemandeImagerie $demande)
    {
        if ($demande->statut !== DemandeImagerie::INTERPRETE) {
            return redirect()->back()->with('error', 'Le compte rendu est disponible après l\'interprétation.');
        }

        return Pdf::loadView('imagerie::compte-rendu', ['demande' => $demande->load('patient', 'interprete', 'avenants'), 'hopital' => $demande->proprietaite])
            ->stream("imagerie-{$demande->num_demande}.pdf");
    }

    private function exigerNonInterprete(DemandeImagerie $demande): void
    {
        if ($demande->statut === DemandeImagerie::INTERPRETE) {
            throw ValidationException::withMessages(['fichiers' => 'Le compte rendu est signé : les images ne changent plus.']);
        }
    }
}
