{{-- @author Mecxer Inc. | © 2026 Mecxer Inc. --}}
@extends('pdf.base')
@section('titre', 'Dossier ' . $patient->num_dossier)
@section('contenu')
    <h1>Copie du dossier de {{ $patient->nom_pat }}</h1>
    <div class="discret">Dossier {{ $patient->num_dossier }} · établie le {{ now()->format('d/m/Y à H:i') }}</div>
    <table class="lignes">
        @foreach(array_filter([
            'Identifiant national de santé' => $patient->ins,
            'Date de naissance' => $patient->date_naissance_estimee ? 'Inconnue, ' . $patient->ageTexte() . ' environ' : $patient->date_naissance?->format('d/m/Y'),
            'Sexe' => ['F' => 'Féminin', 'M' => 'Masculin'][$patient->sexe] ?? null,
            'Téléphone' => $patient->tel_pat, 'Adresse' => $patient->adresse_pat, 'Groupe sanguin' => $patient->groupe_sanguin,
            'Allergies' => $patient->allergies, 'Antécédents' => $patient->antecedents,
        ]) as $libelle => $valeur)
            <tr><td style="width: 30%;"><strong>{{ $libelle }}</strong></td><td>{!! nl2br(e($valeur)) !!}</td></tr>
        @endforeach
    </table>
    @foreach($rubriques as $r)
        @continue(! $r['lignes'])
        <h2 style="font-size: 14px; margin: 24px 0 0;">{{ $r['titre'] }}</h2>
        <table class="lignes">
            <thead><tr>@foreach($r['colonnes'] as $c)<th>{{ $c['label'] }}</th>@endforeach</tr></thead>
            <tbody>
                @foreach($r['lignes'] as $l)
                    <tr>@foreach($r['colonnes'] as $c)
                        @php($v = $l[$c['key']] ?? null)
                        <td>{!! nl2br(e(match ($c['type'] ?? '') {
                            'date' => $v ? \Illuminate\Support\Carbon::parse($v)->format('d/m/Y') : ($c['vide'] ?? ''),
                            'dateHeure' => $v ? \Illuminate\Support\Carbon::parse($v)->format('d/m/Y H:i') : '',
                            'montant' => number_format((float) $v, 2, ',', ' ') . ' ' . ($l['devise'] ?? ''),
                            'valeurs' => collect($v)->map(fn ($x) => $x['texte'] . ($x['anormal'] ? ' (anormal)' : ''))->join("\n"),
                            'lien' => $v['texte'] ?? '',
                            default => $v,
                        })) !!}</td>
                    @endforeach</tr>
                @endforeach
            </tbody>
        </table>
    @endforeach
@endsection
@section('pied', 'Document confidentiel remis à la demande du patient.')
