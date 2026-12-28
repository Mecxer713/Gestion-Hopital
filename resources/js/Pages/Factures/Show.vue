<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { onMounted } from 'vue';

const props = defineProps({
    facture: Object,
    hopital: Object,
    settings: {
        type: Object,
        default: () => ({})
    }
});

const printInvoice = () => {
    window.print();
};

const tvaEnabled = props.settings?.fiscal?.tva_enabled || false;
const tvaRate = tvaEnabled ? parseFloat(props.settings?.fiscal?.tva_rate || 16) : 0;
const taxName = props.settings?.fiscal?.tax_name || 'TVA';

// Le montant total en base est considéré comme TTC puisqu'il est envoyé au paiement
const ttc = parseFloat(props.facture.montant_total);
const ht = ttc / (1 + (tvaRate / 100));
const tvaAmount = ttc - ht;

const currency = props.facture.devise || props.settings?.financial?.default_currency || 'USD';
const decimals = props.settings?.financial?.decimal_places ?? 2;
const symbolPosition = props.settings?.financial?.symbol_position || 'before';

const formatAmount = (value) => {
    let formatted = Number(value).toFixed(decimals);
    if (symbolPosition === 'before') {
        return `${currency} ${formatted}`;
    } else {
        return `${formatted} ${currency}`;
    }
};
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
        <div class="flex items-center space-x-3">
            <Link v-if="facture.statut === 'En attente'" :href="route('factures.checkout', facture.id)" class="inline-flex items-center px-4 py-2 bg-emerald-600 border border-transparent rounded-xl font-semibold text-xs text-white uppercase tracking-widest hover:bg-emerald-700 focus:bg-emerald-700 active:bg-emerald-900 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2 transition ease-in-out duration-150 shadow-sm">
                <svg class="mr-2 h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                </svg>
                Payer la facture
            </Link>

            <Link v-if="facture.statut === 'En attente' && facture.transaction_reference" :href="route('factures.payment.success', facture.id)" class="inline-flex items-center px-4 py-2 bg-white border border-secondary-300 rounded-xl font-semibold text-xs text-secondary-700 uppercase tracking-widest hover:bg-secondary-50 shadow-sm">
                Vérifier le paiement GoPay
            </Link>

            <button @click="printInvoice" class="inline-flex items-center px-4 py-2 bg-primary-600 border border-transparent rounded-xl font-semibold text-xs text-white uppercase tracking-widest hover:bg-primary-700 focus:bg-primary-700 active:bg-primary-900 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2 transition ease-in-out duration-150 shadow-sm">
                <svg class="mr-2 h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                </svg>
                Imprimer / PDF
            </button>
        </div>
    </div>

    <!-- La Facture en tant que telle -->
    <div class="min-h-screen bg-secondary-100 py-10 print-bg-white print-p-0">
        <div class="max-w-3xl mx-auto bg-white shadow-lg print-shadow-none print-w-full print-max-w-none">
            
            <!-- Entête Facture -->
            <div class="p-10 border-b-4 border-primary-600 flex justify-between items-start">
                <div>
                    <h1 class="text-4xl font-bold tracking-tight text-secondary-900 flex items-center gap-2">
                        <svg class="h-10 w-10 text-primary-600" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm-2 10h-4v4h-2v-4H7v-2h4V7h2v4h4v2z"/>
                        </svg>
                        {{ hopital?.nom_firme }}
                    </h1>
                    <div class="mt-4 text-secondary-500 text-sm space-y-1">
                        <p class="flex items-center gap-2">
                            <svg class="h-4 w-4 text-secondary-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                            {{ [hopital?.adresse, hopital?.ville].filter(Boolean).join(', ') }}
                        </p>
                        <p class="flex items-center gap-2">
                            <svg class="h-4 w-4 text-secondary-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                            </svg>
                            {{ hopital?.telephone }}
                        </p>
                    </div>
                </div>
                <div class="text-right">
                    <h2 class="text-3xl font-bold text-secondary-200 uppercase tracking-widest mb-2 flex items-center justify-end gap-2">
                        <svg class="h-8 w-8 text-secondary-200" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        Facture
                    </h2>
                    <p class="text-lg font-mono text-secondary-900 font-bold">{{ facture.num_facture }}</p>
                    <p class="text-secondary-500 mt-1 flex items-center justify-end gap-1">
                        <svg class="h-4 w-4 text-secondary-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                        </svg>
                        {{ new Date(facture.date_facture).toLocaleDateString('fr-FR') }}
                    </p>
                </div>
            </div>

            <!-- Infos Patient & Facture -->
            <div class="p-10 grid grid-cols-2 gap-10">
                <div>
                    <h3 class="text-xs font-bold text-secondary-400 uppercase tracking-widest mb-2 flex items-center gap-1">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                        </svg>
                        Facturé à
                    </h3>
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
                            <td class="py-5 text-right font-mono">{{ formatAmount(ttc) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Total -->
            <div class="bg-secondary-50 p-10 flex justify-end print-bg-white">
                <div class="w-1/2 text-right">
                    <div class="flex justify-between items-center mb-2 text-secondary-600">
                        <span>Sous-total (HT)</span>
                        <span>{{ formatAmount(ht) }}</span>
                    </div>
                    <div class="flex justify-between items-center mb-4 text-secondary-600" v-if="tvaEnabled">
                        <span>{{ taxName }} ({{ tvaRate }}%)</span>
                        <span>{{ formatAmount(tvaAmount) }}</span>
                    </div>
                    <div class="flex justify-between items-center pt-4 border-t-2 border-secondary-200">
                        <span class="text-xl font-bold text-secondary-900">Total Net</span>
                        <span class="text-3xl font-bold text-primary-600 font-mono">{{ formatAmount(ttc) }}</span>
                    </div>
                </div>
            </div>

            <!-- Bloc KongoFiscal (Affiché uniquement si kongo_code_dgi existe) -->
            <div v-if="facture.kongo_code_dgi" class="px-10 pb-10">
                <div class="flex justify-between items-end mb-1 text-xs font-bold text-gray-700 uppercase tracking-widest">
                    <span>--- ELÉMENTS DE SÉCURITÉ DE LA FACTURE NORMALISÉE ---</span>
                    <span>ISF: {{ facture.kongo_isf }}</span>
                </div>
                <div class="border-4 border-gray-200 p-6 flex justify-between items-center bg-white">
                    <div class="w-1/3">
                        <!-- QR Code rendu (si c'est une image base64, sinon on pourrait utiliser un composant QR) -->
                        <img v-if="facture.kongo_qr_code" :src="facture.kongo_qr_code.startsWith('data:') ? facture.kongo_qr_code : 'data:image/png;base64,' + facture.kongo_qr_code" alt="QR Code" class="w-40 h-40 object-contain border border-gray-100" />
                    </div>
                    <div class="w-2/3 text-right space-y-2">
                        <div class="mb-4">
                            <p class="text-sm font-semibold text-gray-800">Code DEF/DGI</p>
                            <p class="text-lg font-bold font-mono text-gray-900 tracking-tight">{{ facture.kongo_code_dgi }}</p>
                        </div>
                        <div class="flex justify-end gap-16 text-sm font-medium">
                            <span class="text-gray-600">DEF NID:</span>
                            <span class="font-bold text-gray-900">{{ facture.kongo_nid }}</span>
                        </div>
                        <div class="flex justify-end gap-16 text-sm font-medium">
                            <span class="text-gray-600">DEF Compteurs:</span>
                            <span class="font-bold text-gray-900">{{ facture.kongo_compteurs }}</span>
                        </div>
                        <div class="flex justify-end gap-16 text-sm font-medium">
                            <span class="text-gray-600">DEF Heure:</span>
                            <span class="font-bold text-gray-900">{{ facture.kongo_heure }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Mentions Légales et Footer -->
            <div class="p-10 text-center text-secondary-500 text-sm border-t border-secondary-100 print-border-none space-y-4">
                <p v-if="settings?.document?.thank_you_message" class="font-medium text-secondary-700">{{ settings.document.thank_you_message }}</p>
                <p v-else>Merci pour votre confiance.</p>

                <div v-if="settings?.document?.bank_info" class="text-xs">
                    <span class="font-bold">Informations bancaires : </span>{{ settings.document.bank_info }}
                </div>
                
                <div v-if="settings?.document?.legal_mentions" class="text-xs text-secondary-400">
                    {{ settings.document.legal_mentions }}
                </div>
                
                <p v-if="settings?.document?.footer_text" class="mt-4 text-xs">{{ settings.document.footer_text }}</p>
                <p v-else class="mt-1">Cette facture est générée informatiquement et est valide sans signature.</p>
            </div>
            
        </div>
    </div>

</template>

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
