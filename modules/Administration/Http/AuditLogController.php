<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Administration\Http;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Tenant;
use Inertia\Inertia;
use Spatie\Activitylog\Models\Activity;

class AuditLogController extends Controller
{
    public function index()
    {
        // Le contenu modifié (données médicales) n'est pas envoyé au navigateur.
        $query = Activity::with('causer:id,name')
            ->select(['id', 'description', 'subject_type', 'subject_id', 'causer_type', 'causer_id', 'created_at']);

        // Un administrateur ne voit que l'activité du personnel de son hôpital.
        if (! auth()->user()->hasRole('SuperAdmin')) {
            $query->where('causer_type', (new User)->getMorphClass())
                ->whereIn('causer_id', User::where('proprietaite_id', Tenant::id() ?? 0)->select('id'));
        }

        return Inertia::render('AuditLogs/Index', [
            'logs' => $query->latest()->paginate(20),
        ]);
    }
}
