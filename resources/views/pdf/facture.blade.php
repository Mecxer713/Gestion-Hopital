<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Facture {{ $facture->num_facture }}</title>
    <style>
        body { font-family: 'Helvetica Neue', 'Helvetica', Helvetica, Arial, sans-serif; padding: 30px; }
        .header { text-align: center; border-bottom: 2px solid #0ea5e9; padding-bottom: 20px; margin-bottom: 30px; }
        .logo { font-size: 24px; font-weight: bold; color: #0ea5e9; }
        .info-section { margin-bottom: 30px; }
        .info-section table { width: 100%; }
        .info-section td { vertical-align: top; }
        .title { font-size: 20px; font-weight: bold; text-transform: uppercase; margin-bottom: 10px; }
        .table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        .table th, .table td { padding: 12px; border: 1px solid #ddd; text-align: left; }
        .table th { background-color: #f8fafc; font-weight: bold; }
        .total-row { font-weight: bold; font-size: 18px; }
        .footer { margin-top: 50px; text-align: center; color: #64748b; font-size: 12px; }
    </style>
</head>
<body>

    <div class="header">
        <div class="logo">HOPITAL DE LA PAIX</div>
        <p>123 Avenue de la Santé, Ville</p>
        <p>Tél : +243 80 000 0000 | Email : contact@hopital.com</p>
    </div>

    <div class="info-section">
        <table>
            <tr>
                <td>
                    <div class="title">FACTURE</div>
                    <p><strong>N° :</strong> {{ $facture->num_facture }}</p>
                    <p><strong>Date :</strong> {{ \Carbon\Carbon::parse($facture->date_facture)->format('d/m/Y') }}</p>
                    <p><strong>Statut :</strong> {{ $facture->statut }}</p>
                </td>
                <td style="text-align: right;">
                    <div class="title">PATIENT</div>
                    <p><strong>Nom :</strong> {{ $facture->nom_patient }}</p>
                </td>
            </tr>
        </table>
    </div>

    <table class="table">
        <thead>
            <tr>
                <th>Description / Motif</th>
                <th style="text-align: right;">Montant</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>{{ $facture->motif }}</td>
                <td style="text-align: right;">{{ number_format($facture->montant_total, 2) }} $</td>
            </tr>
            <tr class="total-row">
                <td style="text-align: right;">TOTAL À PAYER</td>
                <td style="text-align: right;">{{ number_format($facture->montant_total, 2) }} $</td>
            </tr>
        </tbody>
    </table>

    <div class="footer">
        <p>Merci de votre confiance. Pour toute question concernant cette facture, veuillez nous contacter.</p>
    </div>

</body>
</html>
