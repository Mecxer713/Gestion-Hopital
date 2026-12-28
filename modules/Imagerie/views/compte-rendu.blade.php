{{-- @author Mecxer Inc. | © 2026 Mecxer Inc. --}}
@extends('pdf.base')
@section('titre', 'Imagerie ' . $demande->num_demande)
@section('contenu')
    <h1>{{ $demande->modalite }} : {{ $demande->region }}</h1>
    <div class="discret">{{ $demande->num_demande }} · réalisé le {{ $demande->realise_le->format('d/m/Y') }}</div>
    <p>
        <strong>{{ $demande->patient->nom_pat }}</strong> · dossier {{ $demande->patient->num_dossier }} · {{ $demande->patient->ageTexte() }}<br>
        Prescripteur : {{ $demande->prescripteur }}
    </p>
    <h2 style="font-size: 13px;">Indication</h2><p>{!! nl2br(e($demande->indication)) !!}</p>
    <h2 style="font-size: 13px;">Compte rendu</h2><p>{!! nl2br(e($demande->compte_rendu)) !!}</p>
    <h2 style="font-size: 13px;">Conclusion</h2><p><strong>{!! nl2br(e($demande->conclusion)) !!}</strong></p>
    <p class="droite" style="margin-top: 40px;">{{ $demande->interprete?->name }}<br><span class="discret">Interprété le {{ $demande->interprete_le->format('d/m/Y') }}</span></p>
@endsection
