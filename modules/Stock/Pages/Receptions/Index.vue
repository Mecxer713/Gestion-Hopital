<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DataTable from '@/Components/DataTable.vue';
import { montant } from '@/format';
import { Head, Link, router } from '@inertiajs/vue3';

const props = defineProps({
    receptions: {
        type: Object,
        required: true,
    },
    outils: Object,
    devise: String,
});

const columns = [
    { key: 'num_reception', label: 'N° Réception' },
    { key: 'nom_produit', label: 'Produit' },
    { key: 'qte_commande', label: 'Qté Commandée' },
    { key: 'qte_receptionne', label: 'Qté Reçue' },
    { key: 'prix_total', label: 'Total Payé' },
];

const deleteItem = (id) => {
    if (confirm('Voulez-vous vraiment annuler cette réception ? Le stock sera déduit.')) {
        router.delete(route('receptions.destroy', id));
    }
};
</script>

<template>
    <Head title="Réceptions" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <h2 class="font-bold text-2xl text-secondary-900 tracking-tight">
                    Réceptions (Entrées en Stock)
                </h2>
                <Link v-peut="'receptions.create'" :href="route('receptions.create')" class="inline-flex items-center justify-center px-4 py-2.5 border border-transparent shadow-sm text-sm font-medium rounded-xl text-white bg-primary-600 hover:bg-primary-700 transition-colors focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary-500">
                    <svg class="-ml-1 mr-2 h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    Nouvelle Réception
                </Link>
            </div>
        </template>

        <div class="max-w-7xl mx-auto py-10 sm:px-6 lg:px-8">
            <div class="mb-6 bg-primary-50 border border-primary-200 rounded-xl p-4 flex items-start">
                <svg class="h-6 w-6 text-primary-500 mt-0.5 mr-3 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <div class="text-sm text-primary-800">
                    <p class="font-bold">Info Inventaire</p>
                    <p>L'enregistrement d'une réception augmente automatiquement la quantité en stock du produit dans votre base de données.</p>
                </div>
            </div>

            <DataTable 
                :columns="columns"
                :outils="outils" 
                :data="receptions"
                editRoute="receptions.edit"
                deleteRoute="receptions.destroy"
                @delete="deleteItem"
            >
                
                <template #col-num_reception="{ item }">
                    <span class="font-mono text-sm font-semibold text-secondary-700 bg-secondary-100 px-2.5 py-0.5 rounded-md border border-secondary-200">
                        REC-{{ item.num_reception }}
                    </span>
                </template>

                <template #col-nom_produit="{ item }">
                    <div class="font-medium text-secondary-900">
                        {{ item.nom_produit }}
                    </div>
                    <div class="text-xs text-secondary-500 font-mono">
                        Réf: {{ item.num_produit }}
                    </div>
                </template>

                <template #col-qte_commande="{ item }">
                    <span class="text-secondary-600">{{ item.qte_commande }} <span class="text-xs">{{ item.unite_mesure }}</span></span>
                </template>

                <template #col-qte_receptionne="{ item }">
                    <span class="font-bold" :class="parseInt(item.qte_receptionne) < parseInt(item.qte_commande) ? 'text-amber-600' : 'text-emerald-600'">
                        {{ item.qte_receptionne }}
                    </span> 
                    <span class="text-xs text-secondary-500">{{ item.unite_mesure }}</span>
                </template>

                <template #col-prix_total="{ item }">
                    <span class="font-semibold text-secondary-900">
                        {{ montant(item.prix_total, devise) }}
                    </span>
                </template>
            </DataTable>
        </div>
    </AuthenticatedLayout>
</template>
