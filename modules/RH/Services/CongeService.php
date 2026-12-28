<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\RH\Services;

use App\Models\User;
use App\Notifications\Avis;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Agenda\Models\Garde;
use Modules\Agenda\Models\RendezVous;
use Modules\RH\Models\Conge;
use Modules\RH\Models\Contrat;

class CongeService
{
    /** Accorde ou refuse. Retourne ce que l'équipe doit replanifier. */
    public function decider(Conge $conge, bool $accorde, ?string $reponse, User $par): array
    {
        if ($conge->user_id === $par->id) {
            throw ValidationException::withMessages(['conge' => 'Une autre personne doit décider de votre propre congé.']);
        }

        return DB::transaction(function () use ($conge, $accorde, $reponse, $par) {
            if (Conge::lockForUpdate()->find($conge->id)->statut !== Conge::DEMANDE) {
                throw ValidationException::withMessages(['conge' => 'Cette demande est déjà traitée.']);
            }
            [$debut, $fin] = [$conge->du->copy()->startOfDay(), $conge->au->copy()->endOfDay()];
            // L'absence au planning ferme les rendez-vous et le bloc à cette personne.
            $absence = $accorde ? Garde::create([
                'proprietaite_id' => $conge->proprietaite_id, 'user_id' => $conge->user_id, 'type' => Garde::ABSENCE, 'debut' => $debut, 'fin' => $fin,
                'note' => 'Congé', 'valide_le' => now(), 'valide_par_id' => $par->id,
            ]) : null;
            $conge->update(['statut' => $accorde ? Conge::ACCORDE : Conge::REFUSE, 'reponse' => $reponse, 'decide_par_id' => $par->id, 'decide_le' => now(), 'garde_id' => $absence?->id]);
            Avis::envoyer($conge->user, $accorde ? 'Congé accordé' : 'Congé refusé', "Du {$conge->du->format('d/m/Y')} au {$conge->au->format('d/m/Y')}. ".$reponse, route('conges.index', [], false));

            return $accorde ? array_filter([
                'rendez-vous' => RendezVous::where('medecin_id', $conge->user_id)->whereNotIn('statut', ['Annulé', 'Absent', 'Terminé'])->whereBetween('date_heure', [$debut, $fin])->count(),
                'tour(s) de garde ou de service' => Garde::where('user_id', $conge->user_id)->where('type', '!=', Garde::ABSENCE)->pendant($debut, $fin)->count(),
            ]) : [];
        });
    }

    public function annuler(Conge $conge): void
    {
        if (! in_array($conge->statut, [Conge::DEMANDE, Conge::ACCORDE], true) || $conge->au->isPast()) {
            throw ValidationException::withMessages(['conge' => 'Ce congé ne peut plus être annulé.']);
        }
        DB::transaction(function () use ($conge) {
            $conge->garde?->delete();
            $conge->update(['statut' => Conge::ANNULE, 'garde_id' => null]);
        });
    }

    /** Jours de congé annuel de l'année : [droit, pris, reste], ou null sans contrat. */
    public function solde(User $user): ?array
    {
        $contrat = Contrat::enCours()->whereHas('agent', fn ($q) => $q->where('user_id', $user->id))->latest('debut')->first();
        if (! $contrat) {
            return null;
        }
        [$debut, $fin] = [now()->startOfYear(), now()->endOfYear()];
        // Un congé à cheval sur deux années ne compte ici que pour ses jours de cette année.
        $pris = Conge::where(['user_id' => $user->id, 'type' => Conge::ANNUEL, 'statut' => Conge::ACCORDE])->where('du', '<=', $fin)->where('au', '>=', $debut)->get()
            ->sum(fn (Conge $c) => (int) $c->du->max($debut)->startOfDay()->diffInDays($c->au->min($fin)->startOfDay()) + 1);

        return ['droit' => $contrat->jours_conge, 'pris' => $pris, 'reste' => $contrat->jours_conge - $pris];
    }
}
