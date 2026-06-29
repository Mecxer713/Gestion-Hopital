<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreConsultationRequest;
use App\Http\Requests\UpdateConsultationRequest;
use App\Models\Consultation;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ConsultationController extends Controller
{
    public function index()
    {
        $items = Consultation::with('patient')->latest()->paginate(10);
        return Inertia::render('Consultations/Index', ['items' => $items]);
    }

    public function create()
    {
        return Inertia::render('Consultations/Create');
    }

    public function store(StoreConsultationRequest $request)
    {
        Consultation::create($request->validated());
        return redirect()->route('consultations.index')->with('success', 'Créé avec succès.');
    }

    public function edit(Consultation $consultation)
    {
        return Inertia::render('Consultations/Edit', ['item' => $consultation]);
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
}
