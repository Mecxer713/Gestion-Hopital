<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import BoutonLigne from '@/Components/BoutonLigne.vue';
import DataTable from '@/Components/DataTable.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { date, montant, teinte } from '@/format';

const props = defineProps({
    devise_defaut: String,
    factures: {
        type: Object,
        required: true,
    },
    outils: Object,
});

const columns = [
    { key: 'num_facture', label: 'N° Facture' },
    { key: 'date_facture', label: 'Date' },
    { key: 'nom_patient', label: 'Patient' },
    { key: 'motif', label: 'Motif' },
    { key: 'montant_total', label: 'Montant' },
    { key: 'solde', label: 'Reste à payer' },
    { key: 'statut', label: 'Statut' },
];
</script>

<template>
    <Head title="Facturation / Caisse" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <h2 class="font-bold text-2xl text-secondary-900 tracking-tight">
                    Factures
                </h2>
                <div class="flex space-x-3">
                    <Link v-peut="'factures.create'" :href="route('factures.create')" class="inline-flex items-center justify-center px-4 py-2.5 border border-transparent shadow-sm text-sm font-medium rounded-xl text-white bg-primary-600 hover:bg-primary-700 transition-colors focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary-500">
                        <svg class="-ml-1 mr-2 h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                        </svg>
                        Nouvelle Facture
                    </Link>
                </div>
            </div>
        </template>

        <div class="max-w-7xl mx-auto py-10 sm:px-6 lg:px-8">
            <DataTable 
                :columns="columns"
                :outils="outils" 
                :data="factures"
            >

                <template #col-num_facture="{ item }">
                    <span class="font-mono text-sm font-bold text-secondary-900">
                        {{ item.num_facture }}
                    </span>
                </template>

                <template #col-date_facture="{ item }">
                    <span class="text-sm text-secondary-600">
                        {{ date(item.date_facture) }}
                    </span>
                </template>

                <template #col-nom_patient="{ item }">
                    <div class="font-medium text-secondary-900">
                        {{ item.nom_patient }}
                    </div>
                </template>

                <template #col-motif="{ item }">
                    <span class="text-sm text-secondary-600 truncate max-w-[150px] inline-block" :title="item.motif">
                        {{ item.motif }}
                    </span>
                </template>

                <template #col-montant_total="{ item }">
                    <span class="font-bold text-secondary-900">
                        {{ montant(item.montant_total, item.devise || devise_defaut) }}
                    </span>
                </template>

                <template #col-solde="{ item }">
                    <span class="whitespace-nowrap text-secondary-900">{{ item.statut === 'Annulée' ? '' : montant(item.solde, item.devise || devise_defaut) }}</span>
                </template>

                <template #col-statut="{ item }">
                    <span class="rounded-full px-2.5 py-0.5 text-xs font-medium" :class="teinte(item.statut)">{{ item.statut }}</span>
                </template>

                <template #actions="{ item }">
                    <BoutonLigne action="voir" :href="route('factures.show', item.id)" />
                    <BoutonLigne action="pdf" externe target="_blank" :href="route('factures.pdf', item.id)" />
                </template>
            </DataTable>
        </div>
    </AuthenticatedLayout>
</template>
