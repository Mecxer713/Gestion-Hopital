<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DataTable from '@/Components/DataTable.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({
    factures: {
        type: Object,
        required: true,
    }
});

const search = ref('');

const columns = [
    { key: 'num_facture', label: 'N° Facture' },
    { key: 'date_facture', label: 'Date' },
    { key: 'nom_patient', label: 'Patient' },
    { key: 'motif', label: 'Motif' },
    { key: 'montant_total', label: 'Montant' },
    { key: 'statut', label: 'Statut' },
];

const deleteItem = (id) => {
    if (confirm('Voulez-vous vraiment supprimer cette facture ?')) {
        router.delete(route('factures.destroy', id));
    }
};
</script>

<template>
    <Head title="Facturation / Caisse" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <h2 class="font-bold text-2xl text-secondary-900 tracking-tight">
                    Factures (Caisse)
                </h2>
                <Link :href="route('factures.create')" class="inline-flex items-center justify-center px-4 py-2.5 border border-transparent shadow-sm text-sm font-medium rounded-xl text-white bg-primary-600 hover:bg-primary-700 transition-colors focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary-500">
                    <svg class="-ml-1 mr-2 h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    Nouvelle Facture
                </Link>
            </div>
        </template>

        <div class="max-w-7xl mx-auto py-10 sm:px-6 lg:px-8">
            <DataTable 
                :columns="columns" 
                :data="factures"
                editRoute="factures.edit"
                deleteRoute="factures.destroy"
                @delete="deleteItem"
            >
                <template #toolbar>
                    <div class="relative flex-1 max-w-sm">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <svg class="h-5 w-5 text-secondary-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                        </div>
                        <input 
                            v-model="search"
                            type="text" 
                            class="focus:ring-primary-500 focus:border-primary-500 block w-full rounded-xl pl-10 sm:text-sm border-secondary-200" 
                            placeholder="Rechercher une facture..."
                        >
                    </div>
                </template>
                
                <template #col-num_facture="{ item }">
                    <span class="font-mono text-sm font-bold text-secondary-900">
                        {{ item.num_facture }}
                    </span>
                </template>

                <template #col-date_facture="{ item }">
                    <span class="text-sm text-secondary-600">
                        {{ new Date(item.date_facture).toLocaleDateString('fr-FR') }}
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
                        {{ item.montant_total }} $
                    </span>
                </template>

                <template #col-statut="{ item }">
                    <span v-if="item.statut === 'Payée'" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-emerald-100 text-emerald-800 border border-emerald-200">
                        Payée
                    </span>
                    <span v-else-if="item.statut === 'En attente'" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-amber-100 text-amber-800 border border-amber-200">
                        En attente
                    </span>
                    <span v-else-if="item.statut === 'Annulée'" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-rose-100 text-rose-800 border border-rose-200">
                        Annulée
                    </span>
                </template>

                <template #actions="{ item }">
                    <Link :href="route('factures.show', item.id)" class="text-indigo-600 hover:text-indigo-900 inline-flex items-center mr-2" title="Imprimer le Reçu">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                        </svg>
                    </Link>
                    <a :href="route('factures.pdf', item.id)" class="text-emerald-600 hover:text-emerald-900 inline-flex items-center" title="Télécharger PDF" target="_blank">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                        </svg>
                    </a>
                </template>
            </DataTable>
        </div>
    </AuthenticatedLayout>
</template>
