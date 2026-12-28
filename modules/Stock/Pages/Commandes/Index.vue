<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DataTable from '@/Components/DataTable.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({
    commandes: {
        type: Object,
        required: true,
    }
});

const search = ref('');

const columns = [
    { key: 'num_cmd', label: 'N° Commande' },
    { key: 'date_creation', label: 'Date' },
    { key: 'nom_produit', label: 'Produit Commandé' },
    { key: 'qte', label: 'Qté' },
    { key: 'prix_total', label: 'Total' },
];

const deleteItem = (id) => {
    if (confirm('Voulez-vous vraiment supprimer cette commande ?')) {
        router.delete(route('commandes.destroy', id));
    }
};
</script>

<template>
    <Head title="Bons de Commande" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <h2 class="font-bold text-2xl text-secondary-900 tracking-tight">
                    Bons de Commande
                </h2>
                <Link v-peut="'commandes.create'" :href="route('commandes.create')" class="inline-flex items-center justify-center px-4 py-2.5 border border-transparent shadow-sm text-sm font-medium rounded-xl text-white bg-primary-600 hover:bg-primary-700 transition-colors focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary-500">
                    <svg class="-ml-1 mr-2 h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    Nouvelle Commande
                </Link>
            </div>
        </template>

        <div class="max-w-7xl mx-auto py-10 sm:px-6 lg:px-8">
            <DataTable 
                :columns="columns" 
                :data="commandes"
                editRoute="commandes.edit"
                deleteRoute="commandes.destroy"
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
                            placeholder="Rechercher une commande..."
                        >
                    </div>
                </template>
                
                <template #col-num_cmd="{ item }">
                    <span class="font-mono text-sm font-semibold text-primary-700 bg-primary-50 px-2.5 py-0.5 rounded-md border border-primary-200">
                        {{ item.num_cmd }}
                    </span>
                </template>

                <template #col-date_creation="{ item }">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-sm font-medium bg-secondary-100 text-secondary-800">
                        {{ new Date(item.date_creation).toLocaleDateString('fr-FR') }}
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

                <template #col-qte="{ item }">
                    <span class="font-semibold text-secondary-900">{{ item.qte }}</span> <span class="text-xs text-secondary-500">{{ item.unite_mesure }}</span>
                </template>

                <template #col-prix_total="{ item }">
                    <span class="font-semibold text-emerald-600">
                        {{ item.prix_total }} $
                    </span>
                </template>
            </DataTable>
        </div>
    </AuthenticatedLayout>
</template>