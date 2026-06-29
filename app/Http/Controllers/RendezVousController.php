<?php

namespace App\Http\Controllers;

use App\Models\RendezVous;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;

class RendezVousController extends Controller
{
    public function index()
    {
        $rendezvous = RendezVous::with(['patient', 'medecin'])->orderBy('date_heure', 'desc')->paginate(15);
        return Inertia::render('Agenda/Index', [
            'rendezvous' => $rendezvous
        ]);
    }

    public function create()
    {
        $patients = Patient::select('id', 'nom_patient')->get();
        $medecins = User::role('Médecin')->select('id', 'name')->get();

        return Inertia::render('Agenda/Create', [
            'patients' => $patients,
            'medecins' => $medecins
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'patient_id' => 'required|exists:patients,id',
            'medecin_id' => 'required|exists:users,id',
            'date_heure' => 'required|date',
            'motif' => 'required|string|max:255',
            'statut' => 'required|in:Planifié,Terminé,Annulé',
        ]);

        RendezVous::create($validated);
        return redirect()->route('rendezvous.index')->with('success', 'Rendez-vous ajouté.');
    }

    public function destroy(RendezVous $rendezvou)
    {
        $rendezvou->delete();
        return redirect()->route('rendezvous.index')->with('success', 'Rendez-vous supprimé.');
    }
}
