<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Facturation\Models;

use App\Models\Traits\BelongsToProprietaite;
use App\Modules\Extensions;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Patients\Models\Patient;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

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

    /** Facture remplacée par un avoir : elle reste comptée, l'avoir la compense. */
    const CREDITEE = 'Créditée';

    const A_REMBOURSER = 'À rembourser';

    const REMBOURSEE = 'Remboursée';

    const FACTURE = 'Facture';

    const AVOIR = 'Avoir';

    protected $guarded = [];

    protected $appends = ['part_patient', 'solde'];

    /** Ce que le patient doit, une fois la part des payeurs retirée. */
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

    /** Une facture encaissée, déclarée, relevée ou retenue par un autre module ne se modifie plus. */
    public function estModifiable(): bool
    {
        return $this->type_piece !== self::AVOIR
            && $this->statut === self::EN_ATTENTE
            && (float) $this->montant_paye === 0.0
            && ! $this->kongo_code_dgi
            && ! $this->estRelevee()
            && $this->verrou() === null;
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

    public function payeurs()
    {
        return $this->hasMany(FacturePayeur::class)->orderBy('id');
    }

    /** Un payeur a déjà reçu un relevé qui contient cette facture. */
    public function estRelevee(): bool
    {
        return $this->payeurs()->whereNotNull('releve_entreprise_id')->exists();
    }

    public function avoir()
    {
        return $this->hasOne(self::class, 'avoir_de_id');
    }

    public function origine()
    {
        return $this->belongsTo(self::class, 'avoir_de_id');
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    /** Raison pour laquelle un autre module retient cette facture, ou null. */
    public function verrou(): ?string
    {
        return array_values(Extensions::appeler('facture.verrou', $this))[0] ?? null;
    }
}
