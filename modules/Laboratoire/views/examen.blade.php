{{-- @author Mecxer Inc. | © 2026 Mecxer Inc. --}}
@extends('pdf.base')
@section('titre', 'Examen ' . $examen->num_examen)
@section('contenu')
    <h1>Résultats d'examen : {{ $examen->modele?->nom ?? $examen->type_examen }}</h1>
    <div class="discret">{{ $examen->num_examen }} · prescrit le {{ $examen->created_at->format('d/m/Y') }} · résultats du {{ $examen->updated_at->format('d/m/Y') }}</div>
    <p>
        <strong>{{ $examen->patient?->nom_pat }}</strong> · dossier {{ $examen->patient?->num_dossier }} · {{ $examen->patient?->ageTexte() }}
        @if($examen->medecin_prescripteur)<br>Prescripteur : {{ $examen->medecin_prescripteur }}@endif
    </p>
    <table class="lignes">
        <thead><tr><th>Paramètre</th><th class="droite">Résultat</th><th>Unité</th><th>Référence</th><th>Remarque</th></tr></thead>
        <tbody>
            @foreach($examen->resultats as $r)
                <tr>
                    <td>{{ $r->parametre }}</td>
                    <td class="droite {{ $r->anormal ? 'alerte' : '' }}">{{ $r->valeur }}{{ $r->anormal ? ' *' : '' }}</td>
                    <td>{{ $r->unite }}</td>
                    <td>{{ $r->reference() }}</td>
                    <td>{{ $r->interpretation }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    @if($examen->resultats->contains('anormal', true))<p class="discret">* Valeur hors des références.</p>@endif
    @if($examen->description)<p>{{ $examen->description }}</p>@endif
    <p class="droite" style="margin-top: 40px;">Signature et cachet du laboratoire</p>
@endsection
