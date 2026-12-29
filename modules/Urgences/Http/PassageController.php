<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Urgences\Http;

use App\Support\Listes;
use App\Http\Controllers\Controller;
use App\Modules\Extensions;
use App\Support\Constantes;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Modules\Urgences\Models\Passage;
use Modules\Urgences\Services\FileAttenteService;

class PassageController extends Controller
{
    public function __construct(private FileAttenteService $files) {}

    public function index(Request $request)
    {
        $file = $request->validate(['file' => ['nullable', Rule::in(array_keys(Passage::FILES))]])['file'] ?? 'Urgences';
        $passages = fn () => Passage::with('patient:id,nom_pat,num_dossier', 'soignant:id,name')->where('file', $file);

        return Inertia::render('Urgences/Index', [
            'file' => $file,
            'files' => array_keys(Passage::FILES),
            // L'attente est comptée ici : l'horloge et le fuseau du poste peuvent être faux.
            'attente' => $passages()->where('statut', Passage::ATTENTE)->parPriorite()->get()
                ->each(fn (Passage $p) => $p->setAttribute('attend_depuis', (int) $p->arrive_le->diffInMinutes(now()))),
            'en_cours' => $passages()->where('statut', Passage::EN_COURS)->parPriorite()->get(),
            'termines' => $passages()->where('statut', Passage::TERMINE)->where('sorti_le', '>=', now()->subDay())->latest('sorti_le')->limit(50)->get(),
            'niveaux' => config('urgences.niveaux'),
            'soignant' => $request->user()->can('URGENCES:UPDATE'),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'file' => ['required', Rule::in(array_keys(Passage::FILES))],
            'patient_id' => ['nullable', 'required_without:identite_provisoire', 'integer', Tenant::exists('patients')],
            'identite_provisoire' => 'nullable|required_without:patient_id|string|max:255',
            'motif' => 'required|string|max:1000',
        ], ['required_without' => 'Choisissez un patient ou décrivez la personne.']);
        if ($data['patient_id'] ?? null) {
            $data['identite_provisoire'] = null;
            if (Passage::where('patient_id', $data['patient_id'])->where('statut', '!=', Passage::TERMINE)->exists()) {
                throw ValidationException::withMessages(['patient_id' => 'Ce patient est déjà dans une file d\'attente.']);
            }
        }
        $passage = $this->files->accueillir($data, Tenant::id());
        if ($passage->patient) {
            Extensions::appeler('patient.arrive', $passage->patient, ['type' => $data['file'] === 'Urgences' ? 'Urgence' : 'Consultation', 'motif' => mb_substr($data['motif'], 0, 500)]);
        }

        return redirect()->back()->with('success', "Arrivée enregistrée, numéro {$passage->numero}.");
    }

    public function show(Request $request, Passage $passage)
    {
        $soignant = $request->user()->can('DMI:READ');

        return Inertia::render('Urgences/Show', [
            'passage' => $passage->load('patient:id,nom_pat,num_dossier,sexe,date_naissance,age_pat', 'soignant:id,name')->makeVisible($soignant ? ['constantes', 'compte_rendu'] : []),
            'allergies' => $soignant ? $passage->patient()->value('allergies') : null,
            'niveaux' => config('urgences.niveaux'),
            'constantes' => Passage::CONSTANTES,
            'orientations' => Listes::valeurs('urgences.orientations'),
            'soignant' => $request->user()->can('URGENCES:UPDATE'),
        ]);
    }

    /** Rattache un patient arrivé sans identité à son dossier. */
    public function identifier(Request $request, Passage $passage)
    {
        abort_if($passage->patient_id, 409, 'Ce passage a déjà un patient.');
        $passage->update($request->validate(['patient_id' => ['required', 'integer', Tenant::exists('patients')]]));

        return redirect()->back()->with('success', 'Le passage est rattaché au dossier du patient.');
    }

    public function trier(Request $request, Passage $passage)
    {
        $this->exigerOuvert($passage);
        [$regles, $noms] = Constantes::regles('constantes');
        $data = $request->validate(['niveau' => ['required', Rule::in(array_keys(config('urgences.niveaux')))], ...$regles], [], $noms);
        $passage->update([
            'niveau' => (int) $data['niveau'],
            'constantes' => Constantes::nettoyer($data['constantes'] ?? null) ?: null,
            'trie_le' => $passage->trie_le ?? now(),
        ]);

        return redirect()->back()->with('success', 'Tri enregistré.');
    }

    /** Affiche le numéro sur l'écran de la salle d'attente. */
    public function appeler(Request $request, Passage $passage)
    {
        $this->exigerOuvert($passage);
        $passage->update([...$request->validate(['salle' => 'nullable|string|max:50']), 'appele_le' => now()]);

        return redirect()->back()->with('success', "Numéro {$passage->numero} appelé.");
    }

    public function prendreEnCharge(Request $request, Passage $passage)
    {
        $this->exigerOuvert($passage);
        $passage->update(['statut' => Passage::EN_COURS, 'pris_en_charge_le' => $passage->pris_en_charge_le ?? now(), 'soignant_id' => $request->user()->id]);

        return redirect()->route('urgences.show', $passage)->with('success', 'Prise en charge commencée.');
    }

    public function terminer(Request $request, Passage $passage)
    {
        $this->exigerOuvert($passage);
        $data = $request->validate([
            'orientation' => ['required', Listes::regle('urgences.orientations')],
            'compte_rendu' => 'nullable|required_unless:orientation,Parti sans soins|string|max:10000',
        ], ['compte_rendu.required_unless' => 'Le compte rendu est obligatoire.']);
        // Un patient reparti sans être vu n'a pas été pris en charge.
        $vu = $data['orientation'] === 'Parti sans soins' ? $passage->pris_en_charge_le : ($passage->pris_en_charge_le ?? now());
        $passage->update([...$data, 'statut' => Passage::TERMINE, 'sorti_le' => now(), 'pris_en_charge_le' => $vu, 'soignant_id' => $passage->soignant_id ?? $request->user()->id]);

        return redirect()->route('urgences.index', ['file' => $passage->file])->with('success', "Passage {$passage->numero} terminé : {$data['orientation']}.");
    }

    /** Écran de la salle d'attente : des numéros, jamais de nom. */
    public function ecran()
    {
        return Inertia::render('Urgences/Ecran', [
            'appels' => Passage::where('jour', '>=', now()->subDay()->toDateString())->whereNotNull('appele_le')->where('appele_le', '>=', now()->subHours(2))
                ->where('statut', '!=', Passage::TERMINE)->latest('appele_le')->limit(6)->get(['id', 'numero', 'salle', 'appele_le']),
            'attente' => Passage::where('statut', Passage::ATTENTE)->toBase()->selectRaw('file, count(*) as total')->groupBy('file')->pluck('total', 'file'),
            'hopital' => Tenant::current()?->nom_firme,
        ]);
    }

    private function exigerOuvert(Passage $passage): void
    {
        if ($passage->statut === Passage::TERMINE) {
            throw ValidationException::withMessages(['passage' => 'Ce passage est terminé.']);
        }
    }
}
