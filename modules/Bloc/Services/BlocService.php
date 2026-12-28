<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Bloc\Services;

use App\Models\User;
use App\Notifications\Avis;
use App\Support\Acte;
use App\Support\Disponibilite;
use App\Support\Numero;
use App\Support\Tenant;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Bloc\Models\Intervention;
use Modules\Bloc\Models\SalleBloc;

class BlocService
{
    /** Programme ou déplace : la salle, le chirurgien et toute l'équipe doivent être libres. */
    public function programmer(array $data, ?Intervention $intervention = null): Intervention
    {
        $equipe = collect($data['equipe'] ?? [])->keyBy('user_id')->map(fn ($m) => ['fonction' => $m['fonction']]);
        if ($equipe->has($data['chirurgien_id'])) {
            throw ValidationException::withMessages(['equipe' => 'Le chirurgien est déjà indiqué, ne le répétez pas dans l\'équipe.']);
        }
        $debut = Carbon::parse($data['debut']);
        $fin = $debut->copy()->addMinutes((int) $data['duree']);
        unset($data['equipe'], $data['duree']);

        return DB::transaction(function () use ($data, $equipe, $debut, $fin, $intervention) {
            $salle = SalleBloc::lockForUpdate()->findOrFail($data['salle_id']); // deux programmations en même temps
            User::whereKey([$data['chirurgien_id'], ...$equipe->keys()])->orderBy('id')->lockForUpdate()->get(['id']);
            $sauf = $intervention ? ['intervention', $intervention->id] : null;
            Disponibilite::exiger('salle_id', null, $salle->nom, $debut, $fin, $sauf);
            Disponibilite::exiger('chirurgien_id', $data['chirurgien_id'], null, $debut, $fin, $sauf);
            foreach ($equipe->keys() as $membre) {
                if ($refus = Disponibilite::personne($membre, $debut, $fin, $sauf)) {
                    throw ValidationException::withMessages(['equipe' => User::find($membre)?->name.' : '.$refus]);
                }
            }
            if (Intervention::occupante($debut, $fin)->where('patient_id', $data['patient_id'])->when($intervention, fn ($q) => $q->whereKeyNot($intervention->id))->exists()) {
                throw ValidationException::withMessages(['patient_id' => 'Ce patient a déjà une intervention à cette heure.']);
            }

            $champs = [...$data, 'debut' => $debut, 'fin' => $fin];
            $intervention ? $intervention->update($champs) : $intervention = Intervention::create([
                ...$champs, 'user_id' => auth()->id(), 'statut' => Intervention::PROGRAMMEE,
                'numero' => Numero::suivant(Tenant::id(), 'intervention', 'BLOC', 'interventions', 'numero'),
            ]);
            $intervention->equipe()->sync($equipe);
            Avis::envoyer($intervention->load('equipe')->equipe->push($intervention->chirurgien)->reject(fn ($u) => $u->id === auth()->id()),
                'Intervention programmée', "{$intervention->numero}, {$salle->nom}, le {$debut->format('d/m à H:i')}", route('bloc.show', $intervention, false), (bool) $intervention->urgente);

            return $intervention;
        });
    }

    /** Signe une phase : tous les points sont confirmés, dans l'ordre. */
    public function controler(Intervention $intervention, string $phase, array $points, User $par): void
    {
        $attendu = ['anesthesie' => Intervention::PROGRAMMEE, 'incision' => Intervention::EN_COURS, 'sortie' => Intervention::EN_COURS][$phase];
        $faits = $intervention->controles ?? [];
        if (isset($faits[$phase]) || $intervention->statut !== $attendu || ($phase === 'sortie' && ! isset($faits['incision']))) {
            throw ValidationException::withMessages(['controle' => 'Ce contrôle n\'est pas à faire maintenant.']);
        }
        if (count(array_unique($points)) !== count(Intervention::CONTROLES[$phase][1])) {
            throw ValidationException::withMessages(['controle' => 'Confirmez chaque point avant de signer.']);
        }
        $faits[$phase] = ['par' => $par->name, 'par_id' => $par->id, 'le' => now()->format('Y-m-d H:i')];
        $intervention->update(['controles' => $faits]);
    }

    public function commencer(Intervention $intervention): void
    {
        $this->exiger($intervention, Intervention::PROGRAMMEE, 'anesthesie');
        $intervention->update(['statut' => Intervention::EN_COURS, 'commencee_le' => now(), 'fin' => $intervention->fin->max(now()->addMinutes(15))]);
    }

    public function terminer(Intervention $intervention, array $data): void
    {
        $this->exiger($intervention, Intervention::EN_COURS, 'sortie');
        DB::transaction(function () use ($intervention, $data) {
            $intervention->update([...$data, 'statut' => Intervention::TERMINEE, 'fin' => now()]);
            Acte::realise($intervention, $intervention->patient_id, ["bloc:{$intervention->type}", 'bloc'], $intervention->intitule, 'Bloc opératoire');
        });
    }

    private function exiger(Intervention $intervention, string $statut, string $phase): void
    {
        if ($intervention->statut !== $statut) {
            throw ValidationException::withMessages(['controle' => 'Cette intervention n\'en est pas à cette étape.']);
        }
        if (! isset($intervention->controles[$phase])) {
            throw ValidationException::withMessages(['controle' => 'Signez d\'abord la liste de contrôle « '.Intervention::CONTROLES[$phase][0].' ».']);
        }
    }
}
