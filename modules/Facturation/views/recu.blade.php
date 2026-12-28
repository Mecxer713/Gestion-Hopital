{{-- @author Mecxer Inc. | © 2026 Mecxer Inc. --}}
@extends('pdf.base')
@section('titre', 'Reçu ' . $paiement->num_recu)
@section('contenu')
    @php($facture = $paiement->facture)
    <h1>{{ $paiement->montant < 0 ? 'Reçu de remboursement' : 'Reçu de paiement' }} {{ $paiement->num_recu }}</h1>
    <div class="discret">{{ $paiement->recu_le->format('d/m/Y H:i') }}</div>
    <table class="lignes">
        <tr><td>{{ $paiement->montant < 0 ? 'Remboursé à' : 'Reçu de' }}</td><td class="droite">{{ $facture?->nom_patient ?? $paiement->releve?->entreprise?->nom_entrep }}</td></tr>
        <tr><td>Pour</td><td class="droite">{{ $facture ? $facture->type_piece . ' ' . $facture->num_facture : 'Relevé ' . $paiement->releve?->num_releve }}</td></tr>
        <tr><td>Mode de paiement</td><td class="droite">{{ $paiement->mode }}</td></tr>
        <tr class="total"><td>{{ $paiement->montant < 0 ? 'Montant remboursé' : 'Montant reçu' }}</td><td class="droite">{{ number_format(abs($paiement->montant_recu), 2, ',', ' ') }} {{ $paiement->devise_recue }}</td></tr>
        @if($paiement->taux_change)
            <tr><td>Soit, au taux de 1 {{ $paiement->devise }} = {{ rtrim(rtrim($paiement->taux_change, '0'), '.') }} {{ $paiement->devise_recue }}</td><td class="droite">{{ number_format($paiement->montant, 2, ',', ' ') }} {{ $paiement->devise }}</td></tr>
        @endif
        @if($facture && $paiement->montant > 0)
            <tr><td>Total à charge du patient</td><td class="droite">{{ number_format($facture->part_patient, 2, ',', ' ') }} {{ $paiement->devise }}</td></tr>
            <tr><td>Reste à payer à ce jour</td><td class="droite">{{ number_format(max(0, $facture->solde), 2, ',', ' ') }} {{ $paiement->devise }}</td></tr>
        @endif
        <tr><td>Encaissé par</td><td class="droite">{{ $paiement->user?->name ?? 'Paiement en ligne' }}</td></tr>
    </table>
@endsection
