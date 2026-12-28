{{-- @author Mecxer Inc. | © 2026 Mecxer Inc. --}}
@extends('pdf.base')
@section('titre', 'Relevé ' . $releve->num_releve)
@section('contenu')
    <h1>Relevé {{ $releve->num_releve }}</h1>
    <div class="discret">Période : {{ $releve->periode->translatedFormat('F Y') }} · {{ $releve->statut }}@if($releve->regle_le) le {{ $releve->regle_le->format('d/m/Y') }}@endif</div>
    <p><strong>{{ $releve->entreprise->nom_entrep }}</strong><br>{{ $releve->entreprise->adresse }}<br>{{ $releve->entreprise->telephone }}</p>
    <table class="lignes">
        <thead>
            <tr><th>Date</th><th>Facture</th><th>Patient</th><th>N° d'affilié</th><th class="droite">Total</th><th class="droite">Taux</th><th class="droite">À votre charge</th></tr>
        </thead>
        <tbody>
            @foreach($releve->lignes->sortBy('facture.date_facture') as $l)
                @php($f = $l->facture)
                <tr>
                    <td>{{ \Carbon\Carbon::parse($f->date_facture)->format('d/m/Y') }}</td>
                    <td>{{ $f->num_facture }}</td>
                    {{-- Aucun détail des soins : l'employeur n'a pas à connaître le motif médical. --}}
                    <td>{{ $f->nom_patient }}</td>
                    <td>{{ $l->num_affilie }}</td>
                    <td class="droite">{{ number_format($f->montant_total, 2, ',', ' ') }}</td>
                    <td class="droite">{{ $l->taux === null ? 'Programme' : $l->taux . ' %' }}</td>
                    <td class="droite">{{ number_format($l->montant, 2, ',', ' ') }}</td>
                </tr>
            @endforeach
            <tr class="total"><td colspan="6">Total dû ({{ $releve->devise }})</td><td class="droite">{{ number_format($releve->montant, 2, ',', ' ') }}</td></tr>
        </tbody>
    </table>
@endsection
@section('pied', $hopital?->document_settings['bank_info'] ?? 'Document généré informatiquement.')
