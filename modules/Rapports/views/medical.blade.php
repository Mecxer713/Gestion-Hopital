{{-- @author Mecxer Inc. | © 2026 Mecxer Inc. --}}
@extends('pdf.base')
@php
    $ecrire = fn ($v, $unite = '') => $v === null ? 'Non calculé' : trim(number_format($v, floor($v) == $v ? 0 : 1, ',', ' ') . ' ' . $unite);
@endphp
@section('titre', 'Rapport médical')
@section('contenu')
    <style>
        h2 { font-size: 13px; color: #101827; margin: 20px 0 4px; page-break-after: avoid; }
        .chiffres td, .chiffres th, .donnees td, .donnees th { padding: 4px 6px; border-bottom: 1px solid #e2e8f0; font-size: 10px; }
        .chiffres th, .donnees th { background: #f1f5f9; color: #475569; text-align: left; }
        .donnees th.droite, .chiffres th.droite { text-align: right; }
        .barre { height: 7px; background: #168acb; }
        .suite { page-break-before: always; }
    </style>
    @foreach($rapports as $r)
        <div class="{{ $loop->first ? '' : 'suite' }}">
            <h1>{{ $r['titre'] }}</h1>
            <div class="discret">{{ $periode->texte() }} · {{ $r['aide'] }}</div>
            <h2>Chiffres clés</h2>
            <table class="chiffres">
                <tr><th>Indicateur</th><th class="droite">Période</th><th class="droite">Période précédente</th></tr>
                @foreach($r['chiffres'] as $c)
                    <tr><td>{{ $c['nom'] }}</td><td class="droite"><strong>{{ $ecrire($c['valeur'], $c['unite']) }}</strong></td><td class="droite">{{ $ecrire($c['avant'], $c['unite']) }}</td></tr>
                @endforeach
                @foreach($r['etat'] as $c)
                    <tr><td>{{ $c['nom'] }}, aujourd'hui</td><td class="droite"><strong>{{ $ecrire($c['valeur'], $c['unite']) }}</strong></td><td></td></tr>
                @endforeach
            </table>
            @foreach($r['graphiques'] as $g)
                @php
                    $seule = count($g['series']) === 1;
                    $maximum = $seule ? max([0, ...array_filter($g['series'][0]['valeurs'], 'is_numeric')]) : 0;
                    $vide = ! array_filter(array_merge([], ...array_column($g['series'], 'valeurs')));
                @endphp
                <h2>{{ $g['titre'] }}{{ $g['unite'] ? " ({$g['unite']})" : '' }}</h2>
                @if($g['aide'])<div class="discret">{{ $g['aide'] }}</div>@endif
                @if($vide)
                    <div class="discret">Aucune donnée sur cette période.</div>
                @else
                    <table class="donnees">
                        <tr><th></th>@foreach($g['series'] as $s)<th class="droite">{{ $s['nom'] }}</th>@endforeach @if($seule)<th style="width: 45%"></th>@endif</tr>
                        @foreach($g['etiquettes'] as $i => $etiquette)
                            <tr>
                                <td>{{ $etiquette }}</td>
                                @foreach($g['series'] as $s)<td class="droite">{{ ($s['valeurs'][$i] ?? null) === null ? '' : $ecrire($s['valeurs'][$i]) }}</td>@endforeach
                                @if($seule)<td>@if($maximum > 0 && $g['series'][0]['valeurs'][$i] > 0)<div class="barre" style="width: {{ round($g['series'][0]['valeurs'][$i] * 100 / $maximum) }}%"></div>@endif</td>@endif
                            </tr>
                        @endforeach
                    </table>
                @endif
            @endforeach
            @foreach($r['tableaux'] as $t)
                <h2>{{ $t['titre'] }}</h2>
                <table class="donnees">
                    <tr>@foreach($t['colonnes'] as $c)<th class="{{ empty($c['droite']) ? '' : 'droite' }}">{{ $c['label'] }}</th>@endforeach</tr>
                    @forelse($t['lignes'] as $ligne)
                        <tr>@foreach($t['colonnes'] as $c)<td class="{{ empty($c['droite']) ? '' : 'droite' }}">{{ $ligne[$c['key']] ?? '' }}</td>@endforeach</tr>
                    @empty
                        <tr><td colspan="{{ count($t['colonnes']) }}">Aucune ligne.</td></tr>
                    @endforelse
                </table>
            @endforeach
        </div>
    @endforeach
@endsection
@section('pied', 'Édité le ' . now()->format('d/m/Y à H:i') . '. Chiffres sans aucun nom de patient.')
