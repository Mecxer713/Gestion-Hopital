{{-- @author Mecxer Inc. | © 2026 Mecxer Inc. --}}
@extends('pdf.base')
@section('titre', 'Reçu ' . $paiement->num_recu)
@section('contenu')
    @php($facture = $paiement->facture)
    <h1>Reçu de paiement {{ $paiement->num_recu }}</h1>
    <div class="discret">{{ $paiement->recu_le->format('d/m/Y H:i') }}</div>
    <table class="lignes">
        <tr><td>Reçu de</td><td class="droite">{{ $facture?->nom_patient ?? $paiement->releve?->entreprise?->nom_entrep }}</td></tr>
        <tr><td>Pour</td><td class="droite">{{ $facture ? 'Facture ' . $facture->num_facture : 'Relevé ' . $paiement->releve?->num_releve }}</td></tr>
        <tr><td>Mode de paiement</td><td class="droite">{{ $paiement->mode }}</td></tr>
        <tr class="total"><td>Montant reçu</td><td class="droite">{{ number_format($paiement->montant, 2, ',', ' ') }} {{ $paiement->devise }}</td></tr>
        @if($facture)
            <tr><td>Total à charge du patient</td><td class="droite">{{ number_format($facture->part_patient, 2, ',', ' ') }} {{ $paiement->devise }}</td></tr>
            <tr><td>Reste à payer à ce jour</td><td class="droite">{{ number_format(max(0, $facture->solde), 2, ',', ' ') }} {{ $paiement->devise }}</td></tr>
        @endif
        <tr><td>Encaissé par</td><td class="droite">{{ $paiement->user?->name ?? 'Paiement en ligne' }}</td></tr>
    </table>
@endsection
