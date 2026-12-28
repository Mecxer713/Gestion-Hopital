{{-- @author Mecxer Inc. | © 2026 Mecxer Inc. --}}
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Rappel de Rendez-vous</title>
</head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333;">
    <h2>Bonjour {{ $rendezvous->patient?->nom_pat ?? 'cher patient' }},</h2>
    
    <p>Nous vous rappelons que vous avez un rendez-vous prévu le <strong>{{ $rendezvous->date_heure->format('d/m/Y') }}</strong> à <strong>{{ $rendezvous->date_heure->format('H:i') }}</strong>.</p>
    
    <p>Veuillez vous présenter à l'accueil 15 minutes avant l'heure de votre rendez-vous.</p>
    
    <p>Si vous ne pouvez pas vous présenter, merci de nous contacter pour annuler ou reporter.</p>
    
    <p>Cordialement,</p>
    <p>L'équipe de {{ $rendezvous->proprietaite?->nom_firme ?? config('app.name') }}</p>
</body>
</html>
