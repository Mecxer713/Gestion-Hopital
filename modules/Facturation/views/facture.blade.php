{{-- @author Mecxer Inc. | © 2026 Mecxer Inc. --}}
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>{{ $facture->type_piece }} {{ $facture->num_facture }}</title>
    <style>
        body { font-family: 'DejaVu Sans', sans-serif; padding: 20px; color: #334155; font-size: 14px; }
        .header { border-bottom: 2px solid #0ea5e9; padding-bottom: 20px; margin-bottom: 30px; }
        .header table { width: 100%; }
        .logo-text { font-size: 32px; font-weight: bold; color: #0f172a; }
        .logo-text span { color: #0ea5e9; }
        .contact-info { text-align: right; font-size: 13px; color: #64748b; line-height: 1.6; }
        
        .info-section { margin-bottom: 30px; }
        .info-section table { width: 100%; border-spacing: 10px; }
        .info-box { background-color: #f8fafc; border-radius: 8px; padding: 15px; border: 1px solid #e2e8f0; vertical-align: top; width: 48%; }
        
        .title { font-size: 12px; font-weight: bold; text-transform: uppercase; margin-bottom: 12px; color: #94a3b8; letter-spacing: 1px; border-bottom: 1px solid #e2e8f0; padding-bottom: 5px; }
        
        .info-row { margin-bottom: 8px; font-size: 14px; }
        .info-label { font-weight: bold; color: #475569; display: inline-block; width: 60px; }
        
        .table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        .table th, .table td { padding: 12px 15px; border-bottom: 1px solid #e2e8f0; text-align: left; }
        .table th { background-color: #f1f5f9; color: #475569; font-weight: bold; text-transform: uppercase; font-size: 12px; letter-spacing: 0.5px; }
        
        .totals-box { width: 340px; float: right; margin-top: 20px; }
        .totals-box table { width: 100%; border-collapse: collapse; }
        .totals-box td { padding: 6px 0; font-size: 13px; color: #475569; }
        .total-row td { font-weight: bold; font-size: 17px; color: #0ea5e9; border-top: 2px solid #cbd5e1; padding-top: 15px; }
        
        .footer { padding-top: 40px; margin-top: 40px; text-align: center; color: #94a3b8; font-size: 11px; clear: both; border-top: 1px solid #e2e8f0; padding-top: 15px; }
        
        .status-badge { display: inline-block; padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: bold; color: white; text-transform: uppercase; }
        .status-payee { background-color: #10b981; }
        .status-en-attente { background-color: #f59e0b; }
        .status-partielle { background-color: #3b82f6; }
        .status-annulee, .status-creditee { background-color: #ef4444; }
        .status-a-rembourser { background-color: #f59e0b; }
        .status-remboursee { background-color: #10b981; }

        /* Tampon DUPLICATA */
        .duplicata-stamp {
            position: fixed;
            top: 40%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-30deg);
            font-size: 80px;
            font-weight: 900;
            color: rgba(239, 68, 68, 0.18);
            border: 8px solid rgba(239, 68, 68, 0.18);
            padding: 10px 30px;
            border-radius: 10px;
            letter-spacing: 8px;
            z-index: 1000;
            pointer-events: none;
            text-transform: uppercase;
        }
        .duplicata-banner {
            background: #fef2f2;
            border: 2px solid #ef4444;
            border-radius: 8px;
            padding: 8px 16px;
            margin-bottom: 20px;
            text-align: center;
            font-weight: bold;
            color: #dc2626;
            font-size: 13px;
            letter-spacing: 2px;
            text-transform: uppercase;
        }
    </style>
</head>
<body>

    @if(!empty($is_duplicate) && $is_duplicate)
    <div class="duplicata-stamp">DUPLICATA</div>
    <div class="duplicata-banner">⚠ Duplicata — Copie n° {{ $print_count ?? '' }} — Document non original</div>
    @endif

    <div class="header">
        <table>
            <tr>
                <td>
                    <div class="logo-text">{{ $hopital?->nom_firme }}</div>
                    <div style="color: #64748b; font-size: 13px; margin-top: 5px;">{{ $hopital?->slogan }}</div>
                </td>
                <td class="contact-info">
                    {{ $hopital?->adresse }}<br>
                    {{ collect([$hopital?->ville, $hopital?->pays])->filter()->join(', ') }}<br>
                    {{ $hopital?->telephone }}<br>
                    {{ $hopital?->email }}
                </td>
            </tr>
        </table>
    </div>

    <div class="info-section">
        <table>
            <tr>
                <td class="info-box">
                    <div class="title">{{ $facture->type_piece === 'Avoir' ? 'Avoir' : 'Détails de la Facture' }}</div>
                    <div class="info-row"><span class="info-label">N° :</span> {{ $facture->num_facture }}</div>
                    <div class="info-row"><span class="info-label">Date :</span> {{ \Carbon\Carbon::parse($facture->date_facture)->format('d/m/Y') }}</div>
                    @if($facture->origine)<div class="info-row">Annule la facture {{ $facture->origine->num_facture }}. Motif : {{ $facture->motif_avoir }}</div>@endif
                    <div class="info-row" style="margin-top: 10px;">
                        <span class="status-badge status-{{ \Illuminate\Support\Str::slug($facture->statut) }}">{{ $facture->statut }}</span>
                    </div>
                </td>
                <td class="info-box">
                    <div class="title">Facturé à (Patient)</div>
                    <div style="font-size: 18px; font-weight: bold; color: #0f172a; margin-bottom: 5px;">{{ $facture->nom_patient }}</div>
                    <div style="color: #64748b; font-size: 13px;">{{ $facture->patient?->num_dossier ? 'Dossier ' . $facture->patient->num_dossier : '' }}</div>
                </td>
            </tr>
        </table>
    </div>

    <table class="table">
        <thead>
            <tr>
                <th>Désignation</th>
                <th style="text-align: right;">Qté</th>
                <th style="text-align: right;">Prix unitaire</th>
                <th style="text-align: right;">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach($facture->lignes as $ligne)
            <tr>
                <td>{{ $ligne->libelle }}</td>
                <td style="text-align: right;">{{ (float) $ligne->quantite }}</td>
                <td style="text-align: right;">{{ number_format($ligne->prix_brut ?? $ligne->prix_unitaire, 2) }}</td>
                <td style="text-align: right; white-space: nowrap;">{{ number_format($ligne->total, 2) }} {{ $devise }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div class="totals-box">
        <table>
            <tr>
                <td>Sous-total (HT)</td>
                <td style="text-align: right;">{{ number_format($montant_ht, 2) }} {{ $devise }}</td>
            </tr>
            @foreach($detail as $taxe)
            <tr>
                <td>{{ $taxe_nom }} ({{ $taxe['taux'] }}%){{ count($detail) > 1 ? ', groupe ' . $taxe['groupe'] : '' }}</td>
                <td style="text-align: right;">{{ number_format($taxe['taxe'], 2) }} {{ $devise }}</td>
            </tr>
            @endforeach
            <tr class="total-row">
                <td>Total Net</td>
                <td style="text-align: right; font-family: monospace;">{{ number_format($montant_ttc, 2) }} {{ $devise }}</td>
            </tr>
            @if($facture->type_piece !== 'Avoir')
            @foreach($facture->payeurs as $payeur)
            <tr>
                <td>{{ $payeur->entreprise->nom_entrep }}{{ $payeur->taux === null ? '' : " ({$payeur->taux} %)" }}</td>
                <td style="text-align: right;">- {{ number_format($payeur->montant, 2) }} {{ $devise }}</td>
            </tr>
            @endforeach
            <tr>
                <td>À charge du patient</td>
                <td style="text-align: right;">{{ number_format($facture->part_patient, 2) }} {{ $devise }}</td>
            </tr>
            <tr>
                <td>Déjà payé</td>
                <td style="text-align: right;">{{ number_format($facture->montant_paye, 2) }} {{ $devise }}</td>
            </tr>
            <tr>
                <td><strong>Reste à payer</strong></td>
                <td style="text-align: right;"><strong>{{ number_format(max(0, $facture->solde), 2) }} {{ $devise }}</strong></td>
            </tr>
            @endif
        </table>
    </div>

    <div class="footer">
        <p>{{ $documents['thank_you_message'] ?? 'Merci pour votre confiance.' }}</p>
        @if(!empty($documents['bank_info']))<p>Informations bancaires : {{ $documents['bank_info'] }}</p>@endif
        @if(!empty($documents['legal_mentions']))<p>{{ $documents['legal_mentions'] }}</p>@endif
        <p>{{ $documents['footer_text'] ?? 'Cette facture est générée informatiquement et est valide sans signature.' }}</p>
    </div>

</body>
</html>
