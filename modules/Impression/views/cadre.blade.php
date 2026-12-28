{{-- @author Mecxer Inc. | © 2026 Mecxer Inc. --}}
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $titre }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; font-family: Arial, Helvetica, sans-serif; color: #000; }
        .barre { display: flex; flex-wrap: wrap; align-items: end; gap: 12px; padding: 16px; background: #f1f5f9; border-bottom: 1px solid #cbd5e1; font-size: 14px; }
        .barre h1 { flex: 1 1 100%; margin: 0; font-size: 18px; }
        .barre p { flex: 1 1 100%; margin: 0; color: #475569; }
        .barre label { display: grid; gap: 4px; }
        .barre select, .barre input { padding: 8px; border: 1px solid #94a3b8; border-radius: 8px; font-size: 14px; background: #fff; }
        .bouton { display: inline-block; padding: 10px 16px; border: 0; border-radius: 10px; background: #0f74ad; color: #fff; font-size: 14px; font-weight: bold; text-decoration: none; cursor: pointer; }
        .neutre { background: #fff; color: #334155; border: 1px solid #94a3b8; }
        .message { color: #b91c1c !important; font-weight: bold; } .succes { color: #047857 !important; font-weight: bold; }
        @media print { .barre { display: none; } }
        @yield('style')
    </style>
</head>
<body>
    <div class="barre">
        <h1>{{ $titre }}</h1>
        @if (session('success'))<p class="succes">{{ session('success') }}</p>@endif
        @foreach ($errors->all() as $e)<p class="message">{{ $e }}</p>@endforeach
        @yield('barre')
        @if ($imprimante)
            <p>Imprimante prévue pour ce poste : <strong>{{ $imprimante->nom }}</strong>{{ $imprimante->emplacement ? ", {$imprimante->emplacement}" : '' }}.@unless ($envoi) Choisissez-la dans la fenêtre d'impression.@endunless</p>
        @endif
    </div>
    @yield('corps')
</body>
</html>
