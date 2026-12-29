<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DataTable from '@/Components/DataTable.vue';
import { Head, Link, router } from '@inertiajs/vue3';

const props = defineProps({
    items: {
        type: [Array, Object],
        default: () => ({
            data: [],
            total: 0,
            from: 0,
            to: 0,
            links: []
        })
    },
    outils: Object,
});

const columns = [
    { key: 'numF', label: 'Num Fiche' },
    { key: 'dateCreation', label: 'Date Création' },
    { key: 'nomComplet', label: 'Nom Complet' },
    { key: 'age', label: 'Âge' },
];

const deleteItem = (id) => {
    if (confirm('Voulez-vous vraiment supprimer cette consultation ?')) {
        router.delete(route('consultations.destroy', id));
    }
};
</script>

<template>
    <Head title="Consultations" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <h2 class="font-bold text-2xl text-secondary-900 tracking-tight">
                    Gestion des Consultations
                </h2>
                <Link v-peut="'consultations.create'" :href="route('consultations.create')" class="inline-flex items-center justify-center px-4 py-2.5 border border-transparent shadow-sm text-sm font-medium rounded-xl text-white bg-primary-600 hover:bg-primary-700 transition-colors focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary-500">
                    <svg class="-ml-1 mr-2 h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    Nouvelle Consultation
                </Link>
            </div>
        </template>

        <div class="max-w-7xl mx-auto py-10 sm:px-6 lg:px-8">
            <DataTable 
                :columns="columns"
                :outils="outils" 
                :data="items"
                editRoute="consultations.edit"
                deleteRoute="consultations.destroy"
                @delete="deleteItem"
            >
                
                <template #col-nomComplet="{ item }">
                    <div class="font-medium text-secondary-900">{{ item.nomComplet }}</div>
                </template>

                <template #col-dateCreation="{ item }">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-sm font-medium bg-secondary-100 text-secondary-800">
                        {{ item.dateCreation }}
                    </span>
                </template>
            </DataTable>
        </div>
    </AuthenticatedLayout>
</template>