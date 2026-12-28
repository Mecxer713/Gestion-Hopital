<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace App\Models;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Traits\BelongsToProprietaite;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class Facture extends Model
{
    use HasFactory;
    use SoftDeletes;
    use BelongsToProprietaite, LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    const EN_ATTENTE = 'En attente';

    const PARTIELLE = 'Partielle';

    const PAYEE = 'Payée';

    const ANNULEE = 'Annulée';

    protected $guarded = [];

    protected $appends = ['part_patient', 'solde'];

    /** Ce que le patient doit, une fois la part de l'entreprise retirée. */
    protected function partPatient(): Attribute
    {
        return Attribute::get(fn () => round((float) $this->montant_total - (float) $this->part_entreprise, 2));
    }

    /** Reste à payer ; négatif en cas de trop-perçu. */
    protected function solde(): Attribute
    {
        return Attribute::get(fn () => round($this->part_patient - (float) $this->montant_paye, 2));
    }

    public function estPayable(): bool
    {
        return in_array($this->statut, [self::EN_ATTENTE, self::PARTIELLE], true);
    }

    /** Une facture encaissée, déclarée, relevée ou issue de la pharmacie ne se modifie plus. */
    public function estModifiable(): bool
    {
        return $this->statut === self::EN_ATTENTE
            && (float) $this->montant_paye === 0.0
            && ! $this->kongo_code_dgi
            && ! $this->releve_entreprise_id
            && ! $this->delivrance()->exists();
    }

    public function lignes()
    {
        return $this->hasMany(FactureLigne::class)->orderBy('id');
    }

    public function paiements()
    {
        return $this->hasMany(Paiement::class)->orderBy('id');
    }

    public function transactionsGoPay()
    {
        return $this->hasMany(TransactionGoPay::class)->orderBy('id');
    }

    public function entreprise()
    {
        return $this->belongsTo(Entreprise::class)->withTrashed();
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function delivrance()
    {
        return $this->hasOne(Delivrance::class)->whereNull('annulee_le');
    }
}
