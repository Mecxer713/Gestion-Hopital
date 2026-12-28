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
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Modules\Logistique\Models\Equipement;
use Modules\Logistique\Models\Maintenance;

class EquipementController extends Controller
{
    public function index(Request $request)
    {
        $terme = trim((string) $request->input('search'));

        return Inertia::render('Equipements/Index', [
            'equipements' => Equipement::with('service:id,nom')->withMin(['maintenances as prochaine' => fn ($q) => $q->whereNull('faite_le')], 'prevue_le')
                ->when($terme !== '', fn ($q) => $q->where(fn ($q) => $q->whereLike('nom', "%{$terme}%")->orWhereLike('code', "%{$terme}%")->orWhereLike('numero_serie', "%{$terme}%")))
                ->orderByRaw('case when statut = ? then 0 else 1 end', [Equipement::EN_PANNE])->orderBy('nom')->paginate(20)->withQueryString(),
            'a_faire' => Maintenance::with('equipement:id,nom,code')->whereNull('faite_le')->where('prevue_le', '<=', today()->addDays(30))->orderBy('prevue_le')->limit(30)->get(),
            'filters' => ['search' => $terme],
            ...$this->options(),
        ]);
    }

    public function store(Request $request)
    {
        $equipement = DB::transaction(function () use ($request) {
            $equipement = Equipement::create($this->valider($request));
            $this->prochainEntretien($equipement);

            return $equipement;
        });

        return redirect()->route('equipements.show', $equipement)->with('success', 'Équipement ajouté.');
    }

    public function show(Equipement $equipement)
    {
        return Inertia::render('Equipements/Show', [
            'equipement' => $equipement,
            'maintenances' => $equipement->maintenances()->with('user:id,name')->orderByRaw('faite_le is not null')->latest('prevue_le')->limit(100)->get(),
            ...$this->options(),
        ]);
    }

    public function update(Request $request, Equipement $equipement)
    {
        DB::transaction(function () use ($request, $equipement) {
            $equipement->update($this->valider($request, $equipement));
            $this->prochainEntretien($equipement);
        });

        return redirect()->back()->with('success', 'Équipement modifié.');
    }

    public function destroy(Equipement $equipement)
    {
        $equipement->delete();

        return redirect()->route('equipements.index')->with('success', 'Équipement retiré. Son historique est conservé.');
    }

    public function planifier(Request $request, Equipement $equipement)
    {
        $data = $request->validate([
            'type' => ['required', Rule::in([Maintenance::PANNE, Maintenance::ENTRETIEN])],
            'description' => 'required|string|max:1000',
            'prevue_le' => 'nullable|required_if:type,'.Maintenance::ENTRETIEN.'|date',
        ], [], ['prevue_le' => 'date prévue']);
        $panne = $data['type'] === Maintenance::PANNE;
        DB::transaction(function () use ($equipement, $data, $panne, $request) {
            $equipement->maintenances()->create([...$data, 'prevue_le' => $panne ? today() : $data['prevue_le'], 'proprietaite_id' => $equipement->proprietaite_id, 'user_id' => $request->user()->id]);
            if ($panne) {
                $equipement->update(['statut' => Equipement::EN_PANNE]);
            }
        });
        if ($panne) {
            Avis::envoyer(app(Droits::class)->personnes('MAINTENANCES:VALIDATE', $equipement->proprietaite_id)->where('id', '!=', $request->user()->id),
                'Panne signalée', "{$equipement->nom} ({$equipement->code}) : ".mb_substr($data['description'], 0, 120), route('equipements.show', $equipement, false), true);
        }

        return redirect()->back()->with('success', $panne ? 'Panne signalée.' : 'Entretien planifié.');
    }

    public function clore(Request $request, Maintenance $maintenance)
    {
        $data = $request->validate([
            'faite_le' => 'required|date|before_or_equal:today',
            'intervenant' => 'required|string|max:255',
            'resultat' => 'required|string|max:1000',
            'cout' => 'nullable|numeric|min:0|max:9999999999',
        ], [], ['faite_le' => 'date', 'resultat' => 'travail fait']);
        DB::transaction(function () use ($maintenance, $data) {
            if (Maintenance::lockForUpdate()->find($maintenance->id)->faite_le) {
                throw ValidationException::withMessages(['faite_le' => 'Cette maintenance est déjà close.']);
            }
            $maintenance->update($data);
            $equipement = $maintenance->equipement;
            if ($equipement->statut === Equipement::EN_PANNE && ! $equipement->maintenances()->where('type', Maintenance::PANNE)->whereNull('faite_le')->exists()) {
                $equipement->update(['statut' => Equipement::EN_SERVICE]);
            }
            $this->prochainEntretien($equipement, $maintenance->type === Maintenance::ENTRETIEN ? $maintenance->faite_le : null);
        });

        return redirect()->back()->with('success', 'Maintenance close.');
    }

    /** L'entretien périodique se replanifie seul après chaque passage. */
    private function prochainEntretien(Equipement $equipement, ?\DateTimeInterface $dernier = null): void
    {
        $prevu = $equipement->maintenances()->where('type', Maintenance::ENTRETIEN)->whereNull('faite_le')->exists();
        if ($equipement->entretien_mois && ! $prevu && $equipement->statut !== 'Réformé') {
            $equipement->maintenances()->create([
                'proprietaite_id' => $equipement->proprietaite_id, 'type' => Maintenance::ENTRETIEN, 'description' => 'Entretien périodique',
                'prevue_le' => today()->parse($dernier ?? today())->addMonthsNoOverflow($equipement->entretien_mois),
            ]);
        }
    }

    private function options(): array
    {
        return ['services' => Service::choix(), 'categories' => Equipement::CATEGORIES, 'statuts' => Equipement::STATUTS];
    }

    private function valider(Request $request, ?Equipement $equipement = null): array
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:60', Tenant::unique('equipements', 'code')->ignore($equipement)],
            'nom' => 'required|string|max:255',
            'categorie' => ['required', Rule::in(Equipement::CATEGORIES)],
            'service_id' => ['nullable', 'integer', Tenant::exists('services')],
            'marque' => 'nullable|string|max:255', 'modele' => 'nullable|string|max:255', 'numero_serie' => 'nullable|string|max:255',
            'acquis_le' => 'nullable|date', 'garantie_fin' => 'nullable|date',
            'entretien_mois' => 'nullable|integer|min:1|max:120',
            'statut' => ['nullable', Rule::in(Equipement::STATUTS)],
        ], [], ['numero_serie' => 'numéro de série', 'entretien_mois' => 'intervalle d\'entretien']);

        return [...$data, 'statut' => $data['statut'] ?? $equipement?->statut ?? Equipement::EN_SERVICE];
    }
}
