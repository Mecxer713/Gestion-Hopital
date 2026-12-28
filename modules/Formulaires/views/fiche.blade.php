{{-- @author Mecxer Inc. | © 2026 Mecxer Inc. --}}
@extends('pdf.base')
@section('titre', $fiche->titre)
@section('contenu')
    <h1>{{ $fiche->titre }}</h1>
    <p>
        <strong>{{ $fiche->patient->nom_pat }}</strong> · dossier {{ $fiche->patient->num_dossier }} · {{ $fiche->patient->ageTexte() }}
        @if ($fiche->clinique && $fiche->patient->allergies)<br><span class="alerte">Allergies : {{ $fiche->patient->allergies }}</span>@endif
    </p>
    @unless ($fiche->estValide())<p class="alerte">Brouillon, pas encore validé</p>@endunless
    <table class="lignes">
        @foreach ($reponses as $r)
            @if ($r['type'] === 'section')
                <tr><th colspan="2">{{ $r['libelle'] }}</th></tr>
            @else
                <tr><td style="width: 38%;" class="discret">{{ $r['libelle'] }}</td><td>{!! nl2br(e($r['texte'])) !!}</td></tr>
            @endif
        @endforeach
    </table>
    @foreach ($fiche->avenants as $a)
        <p style="margin-top: 14px;"><strong>Avenant du {{ $a->created_at->format('d/m/Y H:i') }}, {{ $a->auteur }}</strong> · {{ $a->motif }}<br>{!! nl2br(e($a->texte)) !!}</p>
    @endforeach
    <p class="droite" style="margin-top: 40px;">{{ $fiche->validePar?->name ?? $fiche->user?->name }}<br><span class="discret">{{ $fiche->estValide() ? 'Validé le '.$fiche->valide_le->format('d/m/Y H:i') : 'Rempli le '.$fiche->created_at->format('d/m/Y H:i') }}</span></p>
@endsection
