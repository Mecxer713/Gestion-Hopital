<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Rapports\Http;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Maatwebsite\Excel\Facades\Excel;
use Modules\Rapports\Exports\RapportExport;
use Modules\Rapports\Services\RapportService;

class RapportController extends Controller
{
    public function __construct(private RapportService $rapports) {}

    public function index(Request $request)
    {
        $mois = $this->mois($request);

        return Inertia::render('Rapports/Index', [
            'mois' => $mois->format('Y-m'),
            'rapport' => $this->rapports->pour($request->user(), $mois),
        ]);
    }

    public function export(Request $request)
    {
        $mois = $this->mois($request);

        return Excel::download(new RapportExport($this->rapports->pour($request->user(), $mois), $mois), "rapport-{$mois->format('Y-m')}.xlsx");
    }

    private function mois(Request $request): Carbon
    {
        $data = $request->validate(['mois' => 'nullable|date_format:Y-m']);

        return Carbon::createFromFormat('!Y-m', $data['mois'] ?? now()->format('Y-m'));
    }
}
