{{-- @author Mecxer Inc. | © 2026 Mecxer Inc. --}}
@extends('impression::cadre')
@section('barre')
        @if ($envoi)
            <form method="post" action="{{ $envoi }}" style="display: flex; gap: 12px; align-items: end;">@csrf<label>Copies <input type="number" name="copies" min="1" max="20" value="1"></label><button class="bouton">Envoyer à {{ $imprimante->nom }}</button></form>
        @endif
        <a class="bouton {{ $envoi ? 'neutre' : '' }}" href="{{ $url }}">Ouvrir le PDF</a>
        @unless ($imprimante)<p>Aucune imprimante n'est affectée à ce document pour ce poste.</p>@endunless
@endsection
