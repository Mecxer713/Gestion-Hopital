<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Rapports\Http;

use App\Http\Controllers\Controller;
use App\Support\Periode;
use App\Support\Tenant;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Maatwebsite\Excel\Facades\Excel;
use Modules\Rapports\Exports\RapportMedicalExport;
use Modules\Rapports\Services\RapportMedicalService;

class RapportMedicalController extends Controller
{
    public function __construct(private RapportMedicalService $rapports) {}

    public function index(Request $request)
    {
        $periode = Periode::depuis($request);

        return Inertia::render('Rapports/Medicaux', [
            'periode' => $periode->pourPage(),
            'choix' => Periode::CHOIX,
            'parties' => $this->rapports->sommaire($request->user(), $periode),
        ]);
    }

    public function show(Request $request, string $rapport)
    {
        $periode = Periode::depuis($request);

        return Inertia::render('Rapports/Medical', [
            'periode' => $periode->pourPage(),
            'choix' => Periode::CHOIX,
            'rapport' => $this->details($request, $rapport, $periode)[0],
            'autres' => collect($this->rapports->pour($request->user()))->map(fn ($s, $cle) => ['value' => $cle, 'label' => $s->titre()])->values(),
        ]);
    }

    public function excel(Request $request, string $rapport)
    {
        $periode = Periode::depuis($request);

        return Excel::download(new RapportMedicalExport($this->details($request, $rapport, $periode), $periode, (string) Tenant::current()?->nom_firme), $this->fichier($rapport, $periode, 'xlsx'));
    }

    public function pdf(Request $request, string $rapport)
    {
        $periode = Periode::depuis($request);

        return Pdf::loadView('rapports::medical', ['rapports' => $this->details($request, $rapport, $periode), 'periode' => $periode, 'hopital' => Tenant::current()])
            ->stream($this->fichier($rapport, $periode, 'pdf'));
    }

    /** Un rapport, ou « tous » ceux que la personne peut voir. */
    private function details(Request $request, string $cle, Periode $periode): array
    {
        $permis = $this->rapports->pour($request->user());
        $choisis = $cle === 'tous' && ! $request->routeIs('rapports.medicaux.show') ? $permis : array_intersect_key($permis, [$cle => true]);
        abort_unless($choisis, 404);

        return array_map(fn (string $c) => $this->rapports->detail($c, $choisis[$c], $request->user(), $periode), array_keys($choisis));
    }

    private function fichier(string $cle, Periode $periode, string $type): string
    {
        return "rapport-medical-{$cle}-{$periode->debut->toDateString()}-{$periode->fin->toDateString()}.{$type}";
    }
}
