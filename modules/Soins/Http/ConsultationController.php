<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Soins\Http;

use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Modules\Patients\Models\Patient;
use Modules\Soins\Http\Requests\StoreConsultationRequest;
use Modules\Soins\Http\Requests\UpdateConsultationRequest;
use Modules\Soins\Models\Consultation;

class ConsultationController extends Controller
{
    public function index()
    {
        $items = Consultation::with('patient')->latest()->paginate(10);
        return Inertia::render('Consultations/Index', ['items' => $items]);
    }

    public function create()
    {
        return Inertia::render('Consultations/Create', ['patients' => $this->patients()]);
    }

    public function store(StoreConsultationRequest $request)
    {
        Consultation::create($request->validated());
        return redirect()->route('consultations.index')->with('success', 'Créé avec succès.');
    }

    public function edit(Consultation $consultation)
    {
        return Inertia::render('Consultations/Edit', ['item' => $consultation, 'patients' => $this->patients()]);
    }

    public function update(UpdateConsultationRequest $request, Consultation $consultation)
    {
        $consultation->update($request->validated());
        return redirect()->route('consultations.index')->with('success', 'Mis à jour avec succès.');
    }

    public function destroy(Consultation $consultation)
    {
        $consultation->delete();
        return redirect()->route('consultations.index')->with('success', 'Supprimé avec succès.');
    }

    private function patients()
    {
        return Patient::orderBy('nom_pat')->get(['id', 'nom_pat', 'age_pat', 'date_naissance', 'adresse_pat']);
    }
}
