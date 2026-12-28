{{-- @author Mecxer Inc. | © 2026 Mecxer Inc. --}}
@extends('pdf.base')
@section('titre', 'Relevé ' . $releve->num_releve)
@section('contenu')
    <h1>Relevé {{ $releve->num_releve }}</h1>
    <div class="discret">Période : {{ $releve->periode->translatedFormat('F Y') }} · {{ $releve->statut }}@if($releve->regle_le) le {{ $releve->regle_le->format('d/m/Y') }}@endif</div>
    <p><strong>{{ $releve->entreprise->nom_entrep }}</strong><br>{{ $releve->entreprise->adresse }}<br>{{ $releve->entreprise->telephone }}</p>
    <table class="lignes">
        <thead>
            <tr><th>Date</th><th>Facture</th><th>Patient</th><th class="droite">Total</th><th class="droite">Taux</th><th class="droite">À charge de l'entreprise</th></tr>
        </thead>
        <tbody>
            @foreach($releve->factures->sortBy('date_facture') as $f)
                <tr>
                    <td>{{ \Carbon\Carbon::parse($f->date_facture)->format('d/m/Y') }}</td>
                    <td>{{ $f->num_facture }}</td>
                    {{-- Aucun détail des soins : l'employeur n'a pas à connaître le motif médical. --}}
                    <td>{{ $f->nom_patient }}</td>
                    <td class="droite">{{ number_format($f->montant_total, 2, ',', ' ') }}</td>
                    <td class="droite">{{ (float) $f->taux_prise_en_charge }} %</td>
                    <td class="droite">{{ number_format($f->part_entreprise, 2, ',', ' ') }}</td>
                </tr>
            @endforeach
            <tr class="total"><td colspan="5">Total dû ({{ $releve->devise }})</td><td class="droite">{{ number_format($releve->montant, 2, ',', ' ') }}</td></tr>
        </tbody>
    </table>
@endsection
@section('pied', $hopital?->document_settings['bank_info'] ?? 'Document généré informatiquement.')
