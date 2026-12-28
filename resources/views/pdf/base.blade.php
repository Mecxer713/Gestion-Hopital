{{-- @author Mecxer Inc. | © 2026 Mecxer Inc. --}}
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>@yield('titre')</title>
    <style>
        body { font-family: 'DejaVu Sans', sans-serif; color: #334155; font-size: 12px; }
        h1 { font-size: 18px; color: #101827; margin: 0 0 4px; }
        table { width: 100%; border-collapse: collapse; }
        .entete { border-bottom: 2px solid #168acb; padding-bottom: 12px; margin-bottom: 18px; }
        .hopital { font-size: 20px; font-weight: bold; color: #101827; }
        .discret { color: #64748b; font-size: 11px; }
        .droite { text-align: right; }
        .lignes { margin-top: 14px; }
        .lignes th { background: #f1f5f9; color: #475569; font-size: 11px; text-align: left; }
        .lignes th, .lignes td { padding: 7px 8px; border-bottom: 1px solid #e2e8f0; vertical-align: top; }
        .lignes th.droite { text-align: right; }
        .total { font-size: 15px; font-weight: bold; color: #101827; }
        .alerte { color: #b91c1c; font-weight: bold; }
        .pied { margin-top: 28px; padding-top: 10px; border-top: 1px solid #e2e8f0; text-align: center; }
    </style>
</head>
<body>
    <table class="entete">
        <tr>
            <td>
                <div class="hopital">{{ $hopital?->nom_firme }}</div>
                <div class="discret">{{ $hopital?->slogan }}</div>
            </td>
            <td class="droite discret">
                {{ $hopital?->adresse }}<br>
                {{ collect([$hopital?->ville, $hopital?->pays])->filter()->join(', ') }}<br>
                {{ $hopital?->telephone }}<br>
                {{ $hopital?->email }}
            </td>
        </tr>
    </table>
    @yield('contenu')
    <div class="pied discret">@yield('pied', 'Document généré informatiquement.')</div>
</body>
</html>
