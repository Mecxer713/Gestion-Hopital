<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */


namespace App\Models\Traits;

use App\Models\Avenant;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * Pièce qui se valide (colonnes valide_le et valide_par_id). Une fois validée, elle ne se modifie
 * plus et ne se supprime plus : on y ajoute un avenant.
 */
trait Validable
{
    protected static function bootValidable(): void
    {
        static::updating(function ($piece) {
            if ($piece->getRawOriginal('valide_le') !== null && array_diff(array_keys($piece->getDirty()), [...$piece->champsLibres(), 'updated_at'])) {
                $piece->refuserModification();
            }
        });
        // Accolades voulues : renvoyer « false » annulerait la suppression sans rien dire.
        static::deleting(function ($piece) {
            if ($piece->getRawOriginal('valide_le') !== null) {
                $piece->refuserModification();
            }
        });
    }

    /** Champs qui vivent encore après la validation, comme un lien vers une autre pièce. */
    protected function champsLibres(): array
    {
        return [];
    }

    public function initializeValidable(): void
    {
        $this->mergeCasts(['valide_le' => 'datetime:Y-m-d H:i']);
    }

    public function estValide(): bool
    {
        return $this->valide_le !== null;
    }

    public function valider(User $user, array $champs = []): void
    {
        if ($this->estValide()) {
            $this->refuserModification();
        }
        $this->update([...$champs, 'valide_le' => now(), 'valide_par_id' => $user->id]);
    }

    public function ajouterAvenant(User $user, string $motif, string $texte): Avenant
    {
        if (! $this->estValide()) {
            throw ValidationException::withMessages(['texte' => 'Cette pièce n\'est pas encore validée : modifiez-la directement.']);
        }

        return $this->avenants()->create(['proprietaite_id' => $this->proprietaite_id, 'user_id' => $user->id, 'auteur' => $user->name, 'motif' => $motif, 'texte' => $texte]);
    }

    public function avenants()
    {
        return $this->morphMany(Avenant::class, 'sujet')->orderBy('id');
    }

    public function validePar()
    {
        return $this->belongsTo(User::class, 'valide_par_id');
    }

    public function refuserModification(): never
    {
        throw ValidationException::withMessages(['validation' => 'Cette pièce est validée et ne change plus. Ajoutez un avenant.']);
    }
}
