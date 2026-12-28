{{-- @author Mecxer Inc. | © 2026 Mecxer Inc. --}}
@extends('impression::cadre')
@section('style')
        @@page { size: {{ $modele->largeur }}mm {{ $modele->hauteur }}mm; margin: 0; }
        .etiquette { position: relative; width: {{ $modele->largeur }}mm; height: {{ $modele->hauteur }}mm; overflow: hidden; background: #fff; break-after: page; }
        .etiquette:last-child { break-after: auto; }
        .element { position: absolute; overflow: hidden; line-height: 1.12; white-space: pre-line; overflow-wrap: anywhere; }
        .element svg, .element img { display: block; width: 100%; height: 100%; object-fit: contain; }
        @media screen { .etiquette { margin: 16px; outline: 1px dashed #94a3b8; } }
@endsection
@section('barre')
        <form method="get" style="display: contents;">
            @if ($modeles->count() > 1)
                <label>Modèle <select name="modele" onchange="this.form.submit()">@foreach ($modeles as $m)<option value="{{ $m->id }}" @selected($m->id === $modele->id)>{{ $m->nom }}</option>@endforeach</select></label>
            @endif
            <label>Copies <input type="number" name="copies" min="1" max="50" value="{{ $copies }}" onchange="this.form.submit()"></label>
        </form>
        @if ($envoi)
            <form method="post" action="{{ $envoi }}">@csrf<input type="hidden" name="modele" value="{{ $modele->id }}"><input type="hidden" name="copies" value="{{ $copies }}"><button class="bouton">Envoyer à {{ $imprimante->nom }}</button></form>
        @endif
        <button type="button" class="bouton {{ $envoi ? 'neutre' : '' }}" onclick="window.print()">Imprimer</button>
        <p>Format {{ $modele->largeur }} x {{ $modele->hauteur }} mm. Dans la fenêtre d'impression, gardez l'échelle à 100 % et les marges à « Aucune ».</p>
@endsection
@section('corps')
    @foreach ($etiquettes as $elements)
        @for ($c = 0; $c < $copies; $c++)
            <div class="etiquette">
                @foreach ($elements as $e)
                    @php($position = "left: {$e['x']}mm; top: {$e['y']}mm; width: {$e['largeur']}mm; height: {$e['hauteur']}mm;")
                    @if ($e['type'] === 'trait')
                        <div class="element" style="{{ $position }} {{ min($e['largeur'], $e['hauteur']) < 1 ? 'background: #000; print-color-adjust: exact; -webkit-print-color-adjust: exact;' : 'border: 0.3mm solid #000;' }}"></div>
                    @elseif ($e['type'] === 'logo')
                        @if ($logo)<div class="element" style="{{ $position }}"><img src="{{ $logo }}" alt=""></div>@endif
                    @elseif ($e['svg'])
                        <div class="element" style="{{ $position }}">{!! $e['svg'] !!}</div>
                    @else
                        <div class="element" style="{{ $position }} font-size: {{ $e['taille'] }}pt; text-align: {{ ['centre' => 'center', 'droite' => 'right'][$e['aligne']] ?? 'left' }}; {{ ! empty($e['gras']) ? 'font-weight: bold;' : '' }}">{{ $e['texte'] }}</div>
                    @endif
                @endforeach
            </div>
        @endfor
    @endforeach
@endsection
