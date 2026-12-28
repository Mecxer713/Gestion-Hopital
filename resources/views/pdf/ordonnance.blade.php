{{-- @author Mecxer Inc. | © 2026 Mecxer Inc. --}}
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Ordonnance {{ $ordonnance->num_ordonnance }}</title>
    <style>
        body { font-family: 'DejaVu Sans', sans-serif; padding: 0 20px; }
        .header { text-align: center; border-bottom: 2px solid #10b981; padding-bottom: 20px; margin-bottom: 30px; }
        .logo { font-size: 28px; font-weight: bold; color: #10b981; }
        .medecin-info { text-align: right; margin-bottom: 30px; font-weight: bold; }
        .patient-info { border: 1px solid #e2e8f0; padding: 15px; border-radius: 8px; margin-bottom: 30px; background-color: #f8fafc; }
        .prescription { margin-top: 30px; min-height: 180px; }
        .medicaments { font-size: 14px; line-height: 1.7; white-space: pre-wrap; }
        .footer { page-break-inside: avoid; margin-top: 50px; text-align: right; }
        .signature { margin-top: 20px; border-top: 1px solid #000; width: 200px; display: inline-block; text-align: center; padding-top: 5px; }
    </style>
</head>
<body>

    <div class="header">
        <div class="logo">{{ $hopital?->nom_firme }}</div>
        <p>{{ collect([$hopital?->adresse, $hopital?->ville, $hopital?->telephone])->filter()->join(' · ') }}</p>
    </div>

    <div class="medecin-info">
        <p>{{ $medecin }}</p>
        <p>Date : {{ \Carbon\Carbon::parse($ordonnance->datedes)->format('d/m/Y') }}</p>
    </div>

    <div class="patient-info">
        <h3 style="margin-top: 0; color: #334155;">Informations du Patient</h3>
        <p><strong>Nom :</strong> {{ $ordonnance->nom_malade }}</p>
        <p>
            <strong>Âge :</strong> {{ $ordonnance->age }} ans &nbsp;&nbsp;&nbsp;
            <strong>Sexe :</strong> {{ $ordonnance->sexe }}
            @if($ordonnance->poids) &nbsp;&nbsp;&nbsp; <strong>Poids :</strong> {{ (float) $ordonnance->poids }} kg @endif
        </p>
    </div>

    <h2 style="text-align: center; border-bottom: 1px solid #ccc; display: inline-block; padding-bottom: 5px;">ORDONNANCE MÉDICALE</h2>

    <div class="prescription">
        <div class="medicaments">{{ $ordonnance->medicaments }}</div>
    </div>

    <div class="footer">
        <p>Signature et Cachet</p>
        <div class="signature">{{ $medecin }}</div>
    </div>

</body>
</html>
