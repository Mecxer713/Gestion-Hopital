<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { onMounted } from 'vue';

const props = defineProps({
    facture: Object,
});

const printInvoice = () => {
    window.print();
};

// Optionally auto-print when page loads, but it's better to let the user click
// onMounted(() => {
//     setTimeout(() => window.print(), 500);
// });
</script>

<template>
    <Head title="Reçu / Facture" />

    <!-- Container d'actions en haut (caché à l'impression) -->
    <div class="print-hide bg-secondary-50 p-4 border-b border-secondary-200 flex justify-between items-center no-print">
        <Link :href="route('factures.index')" class="inline-flex items-center text-sm font-medium text-secondary-600 hover:text-secondary-900 transition-colors">
            <svg class="mr-2 h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
            </svg>
            Retour aux factures
        </Link>
        <button @click="printInvoice" class="inline-flex items-center px-4 py-2 bg-primary-600 border border-transparent rounded-xl font-semibold text-xs text-white uppercase tracking-widest hover:bg-primary-700 focus:bg-primary-700 active:bg-primary-900 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2 transition ease-in-out duration-150 shadow-sm">
            <svg class="mr-2 h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
            </svg>
            Imprimer / PDF
        </button>
    </div>

    <!-- La Facture en tant que telle -->
    <div class="min-h-screen bg-secondary-100 py-10 print-bg-white print-p-0">
        <div class="max-w-3xl mx-auto bg-white shadow-lg print-shadow-none print-w-full print-max-w-none">
            
            <!-- Entête Facture -->
            <div class="p-10 border-b-4 border-primary-600 flex justify-between items-start">
                <div>
                    <h1 class="text-4xl font-bold tracking-tight text-secondary-900">MediCare<span class="text-primary-600">Pro</span></h1>
                    <p class="mt-2 text-secondary-500 text-sm">
                        Hôpital & Centre Médical<br>
                        123 Avenue de la Santé<br>
                        Kinshasa, RDC<br>
                        +243 81 000 0000
                    </p>
                </div>
                <div class="text-right">
                    <h2 class="text-3xl font-bold text-secondary-200 uppercase tracking-widest mb-2">Facture</h2>
                    <p class="text-lg font-mono text-secondary-900 font-bold">{{ facture.num_facture }}</p>
                    <p class="text-secondary-500 mt-1">Date: {{ new Date(facture.date_facture).toLocaleDateString('fr-FR') }}</p>
                </div>
            </div>

            <!-- Infos Patient & Facture -->
            <div class="p-10 grid grid-cols-2 gap-10">
                <div>
                    <h3 class="text-xs font-bold text-secondary-400 uppercase tracking-widest mb-2">Facturé à</h3>
                    <p class="text-lg font-bold text-secondary-900">{{ facture.nom_patient }}</p>
                    <p class="text-secondary-500 text-sm mt-1">Patient de l'Hôpital</p>
                </div>
                <div class="text-right">
                    <h3 class="text-xs font-bold text-secondary-400 uppercase tracking-widest mb-2">Détails de Paiement</h3>
                    <div class="inline-flex items-center px-3 py-1 rounded-full text-sm font-bold border" :class="{
                        'bg-emerald-50 text-emerald-700 border-emerald-200': facture.statut === 'Payée',
                        'bg-amber-50 text-amber-700 border-amber-200': facture.statut === 'En attente',
                        'bg-rose-50 text-rose-700 border-rose-200': facture.statut === 'Annulée'
                    }">
                        Statut : {{ facture.statut }}
                    </div>
                </div>
            </div>

            <!-- Lignes de facturation (simplifié car on a juste le montant total) -->
            <div class="px-10 pb-10">
                <table class="w-full text-left">
                    <thead>
                        <tr class="border-b-2 border-secondary-200 text-secondary-500 text-sm">
                            <th class="py-3 font-semibold uppercase tracking-wider">Description / Motif</th>
                            <th class="py-3 font-semibold uppercase tracking-wider text-right">Montant</th>
                        </tr>
                    </thead>
                    <tbody class="text-secondary-900 text-lg">
                        <tr class="border-b border-secondary-100">
                            <td class="py-5 font-medium">{{ facture.motif }}</td>
                            <td class="py-5 text-right font-mono">{{ facture.montant_total }} $</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Total -->
            <div class="bg-secondary-50 p-10 flex justify-end print-bg-white">
                <div class="w-1/2 text-right">
                    <div class="flex justify-between items-center mb-2 text-secondary-600">
                        <span>Sous-total</span>
                        <span>{{ facture.montant_total }} $</span>
                    </div>
                    <div class="flex justify-between items-center mb-4 text-secondary-600">
                        <span>TVA (0%)</span>
                        <span>0.00 $</span>
                    </div>
                    <div class="flex justify-between items-center pt-4 border-t-2 border-secondary-200">
                        <span class="text-xl font-bold text-secondary-900">Total Net</span>
                        <span class="text-3xl font-bold text-primary-600 font-mono">{{ facture.montant_total }} $</span>
                    </div>
                </div>
            </div>

            <!-- Footer -->
            <div class="p-10 text-center text-secondary-400 text-sm border-t border-secondary-100 print-border-none">
                <p>Merci pour votre confiance en MediCarePro.</p>
                <p class="mt-1">Cette facture est générée informatiquement et est valide sans signature.</p>
            </div>
            
        </div>
    </div>

    <style>
        /* Styles d'impression */
        @media print {
            .no-print {
                display: none !important;
            }
            body {
                background-color: white !important;
            }
            .print-bg-white {
                background-color: white !important;
            }
            .print-p-0 {
                padding: 0 !important;
            }
            .print-shadow-none {
                box-shadow: none !important;
            }
            .print-w-full {
                width: 100% !important;
            }
            .print-max-w-none {
                max-width: none !important;
            }
            .print-border-none {
                border: none !important;
            }
        }
    </style>
</template>
