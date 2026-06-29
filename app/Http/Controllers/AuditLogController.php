<?php

namespace App\Http\Controllers;

use Spatie\Activitylog\Models\Activity;
use Inertia\Inertia;

class AuditLogController extends Controller
{
    public function index()
    {
        // Load the related causer (user who performed the action)
        $logs = Activity::with('causer')->latest()->paginate(20);
        
        return Inertia::render('AuditLogs/Index', [
            'logs' => $logs
        ]);
    }
}
