<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DataTable from '@/Components/DataTable.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({
    chambres: {
        type: Object,
        required: true,
    }
});

const search = ref('');

const columns = [
    { key: 'numero', label: 'N° Chambre' },
    { key: 'localisation', label: 'Localisation / Pavillon' },
    { key: 'capacite', label: 'Capacité (Lits)' },
    { key: 'etat', label: 'Statut' },
];

const deleteItem = (id) => {
    if (confirm('Voulez-vous vraiment supprimer cette chambre ?')) {
        router.delete(route('chambres.destroy', id));
    }
};
</script>

<template>
    <Head title="Chambres" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <h2 class="font-bold text-2xl text-secondary-900 tracking-tight">
                    Gestion des Chambres
                </h2>
                <Link v-peut="'chambres.create'" :href="route('chambres.create')" class="inline-flex items-center justify-center px-4 py-2.5 border border-transparent shadow-sm text-sm font-medium rounded-xl text-white bg-primary-600 hover:bg-primary-700 transition-colors focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary-500">
                    <svg class="-ml-1 mr-2 h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    Ajouter Chambre
                </Link>
            </div>
        </template>

        <div class="max-w-7xl mx-auto py-10 sm:px-6 lg:px-8">
            <DataTable 
                :columns="columns" 
                :data="chambres"
                editRoute="chambres.edit"
                deleteRoute="chambres.destroy"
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
                            placeholder="Rechercher une chambre..."
                        >
                    </div>
                </template>
                
                <template #col-numero="{ item }">
                    <div class="flex items-center">
                        <div class="flex-shrink-0 h-10 w-10">
                            <div class="h-10 w-10 rounded-xl bg-primary-100 flex items-center justify-center text-primary-600 font-bold">
                                {{ item.numero }}
                            </div>
                        </div>
                        <div class="ml-4">
                            <div class="text-sm font-bold text-secondary-900">
                                Chambre {{ item.numero }}
                            </div>
                        </div>
                    </div>
                </template>

                <template #col-capacite="{ item }">
                    <span class="inline-flex items-center text-sm font-medium text-secondary-700">
                        <svg class="mr-1.5 h-4 w-4 text-secondary-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                        </svg>
                        {{ item.capacite }} lit(s)
                    </span>
                </template>

                <template #col-etat="{ item }">
                    <span v-if="item.etat" class="inline-flex items-center px-2.5 py-0.5 rounded-md text-sm font-medium bg-rose-100 text-rose-800">
                        <span class="w-2 h-2 mr-1.5 bg-rose-500 rounded-full"></span>
                        Occupée / Indisponible
                    </span>
                    <span v-else class="inline-flex items-center px-2.5 py-0.5 rounded-md text-sm font-medium bg-emerald-100 text-emerald-800">
                        <span class="w-2 h-2 mr-1.5 bg-emerald-500 rounded-full"></span>
                        Disponible
                    </span>
                </template>
            </DataTable>
        </div>
    </AuthenticatedLayout>
</template>
