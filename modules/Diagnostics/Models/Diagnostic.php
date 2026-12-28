<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Diagnostics\Models;

use App\Models\Traits\BelongsToProprietaite;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Patients\Models\Patient;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Diagnostic extends Model
{
    use BelongsToProprietaite, LogsActivity, SoftDeletes;

    const TYPES = ['Principal', 'Associé'];

    const CERTITUDES = ['Suspecté', 'Confirmé'];

    protected $guarded = [];

    protected $casts = ['date' => 'date:Y-m-d'];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logAll()->logOnlyDirty()->dontSubmitEmptyLogs();
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function code()
    {
        return $this->belongsTo(CodeDiagnostic::class, 'code_diagnostic_id');
    }

    public function auteur()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
