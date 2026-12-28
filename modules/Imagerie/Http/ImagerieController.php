<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Imagerie\Http;

use App\Http\Controllers\Controller;
use App\Support\Numero;
use App\Support\Tenant;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Modules\Imagerie\Models\DemandeImagerie;
use Modules\Imagerie\Services\ImageService;
use Modules\Patients\Models\Patient;

class ImagerieController extends Controller
{
    public function __construct(private ImageService $images) {}

    public function index(Request $request)
    {
        $filtres = $request->validate(['search' => 'nullable|string|max:255', 'statut' => ['nullable', Rule::in([DemandeImagerie::DEMANDE, DemandeImagerie::REALISE, DemandeImagerie::INTERPRETE])]]);

        return Inertia::render('Imagerie/Index', [
            'demandes' => DemandeImagerie::with('patient:id,nom_pat,num_dossier')->withCount('images')
                ->when($filtres['statut'] ?? null, fn ($q, $s) => $q->where('statut', $s))
                ->when($filtres['search'] ?? null, fn ($q, $terme) => $q->where(fn ($q) => $q->whereLike('num_demande', "%{$terme}%")
                    ->orWhereHas('patient', fn ($q) => $q->whereLike('nom_pat', "%{$terme}%"))))
                // Les urgences non interprétées d'abord.
                ->orderByRaw("case when urgent and statut <> 'Interprété' then 0 else 1 end")->latest('id')
                ->paginate(20)->withQueryString(),
            'filters' => $filtres,
        ]);
    }

    public function create(Request $request)
    {
        $patient = $request->filled('patient') ? Patient::find($request->integer('patient')) : null;

        return Inertia::render('Imagerie/Create', [
            'patient' => $patient?->only(['id', 'nom_pat', 'num_dossier']),
            'modalites' => DemandeImagerie::MODALITES,
            'prescripteur' => $request->user()->hasRole('Médecin') ? $request->user()->name : '',
        ]);
    }

    public function store(Request $request)
    {
        $demande = DemandeImagerie::create([
            ...$request->validate([
                'patient_id' => ['required', 'integer', Tenant::exists('patients')],
                'modalite' => ['required', Rule::in(DemandeImagerie::MODALITES)],
                'region' => 'required|string|max:255',
                'indication' => 'required|string|max:2000',
                'prescripteur' => 'required|string|max:255',
                'urgent' => 'boolean',
            ]),
            'num_demande' => Numero::suivant(Tenant::id(), 'imagerie', 'IMG', 'demandes_imagerie', 'num_demande'),
        ]);

        return redirect()->route('imagerie.show', $demande)->with('success', "Demande {$demande->num_demande} enregistrée.");
    }

    public function show(Request $request, DemandeImagerie $demande)
    {
        return Inertia::render('Imagerie/Show', [
            'demande' => $demande->load('patient:id,nom_pat,num_dossier', 'images', 'interprete:id,name'),
            'taille_max' => config('imagerie.taille_max'),
            'medecin' => $this->estMedecin($request),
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

    /** Seul un médecin signe un compte rendu. */
    public function interpreter(Request $request, DemandeImagerie $demande)
    {
        abort_unless($this->estMedecin($request), 403);
        $data = $request->validate(['compte_rendu' => 'required|string|max:20000', 'conclusion' => 'required|string|max:5000']);
        $demande->update([
            ...$data, 'statut' => DemandeImagerie::INTERPRETE, 'realise_le' => $demande->realise_le ?? now(),
            'interprete_par_id' => $request->user()->id, 'interprete_le' => now(),
        ]);

        return redirect()->back()->with('success', 'Compte rendu enregistré.');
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

        return Pdf::loadView('imagerie::compte-rendu', ['demande' => $demande->load('patient', 'interprete'), 'hopital' => $demande->proprietaite])
            ->stream("imagerie-{$demande->num_demande}.pdf");
    }

    private function estMedecin(Request $request): bool
    {
        return $request->user()->hasRole('Médecin');
    }

    private function exigerNonInterprete(DemandeImagerie $demande): void
    {
        if ($demande->statut === DemandeImagerie::INTERPRETE) {
            throw ValidationException::withMessages(['fichiers' => 'Le compte rendu est signé : les images ne changent plus.']);
        }
    }
}
