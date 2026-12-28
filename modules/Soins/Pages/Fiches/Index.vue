<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DataTable from '@/Components/DataTable.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({
    fiches: {
        type: Object,
        required: true,
    }
});

const search = ref('');

const columns = [
    { key: 'numF', label: 'Num Fiche' },
    { key: 'nomComplet', label: 'Patient' },
    { key: 'dateCreation', label: 'Date' },
    { key: 'poids', label: 'Poids (kg)' },
    { key: 'temperature', label: 'Température (°C)' },
];

const deleteItem = (id) => {
    if (confirm('Voulez-vous vraiment supprimer cette fiche médicale ?')) {
        router.delete(route('fiches.destroy', id));
    }
};
</script>

<template>
    <Head title="Fiches Médicales" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <h2 class="font-bold text-2xl text-secondary-900 tracking-tight">
                    Fiches Médicales (Triages)
                </h2>
                <Link v-peut="'fiches.create'" :href="route('fiches.create')" class="inline-flex items-center justify-center px-4 py-2.5 border border-transparent shadow-sm text-sm font-medium rounded-xl text-white bg-primary-600 hover:bg-primary-700 transition-colors focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary-500">
                    <svg class="-ml-1 mr-2 h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    Nouvelle Fiche
                </Link>
            </div>
        </template>

        <div class="max-w-7xl mx-auto py-10 sm:px-6 lg:px-8">
            <DataTable 
                :columns="columns" 
                :data="fiches"
                editRoute="fiches.edit"
                deleteRoute="fiches.destroy"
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
                            placeholder="Rechercher une fiche..."
                        >
                    </div>
                </template>
                
                <template #col-numF="{ item }">
                    <span class="font-mono text-sm font-semibold text-primary-700 bg-primary-50 px-2.5 py-0.5 rounded-md border border-primary-200">
                        {{ item.numF }}
                    </span>
                </template>
                
                <template #col-nomComplet="{ item }">
                    <div class="flex items-center">
                        <div class="flex-shrink-0 h-10 w-10">
                            <div class="h-10 w-10 rounded-full bg-primary-100 flex items-center justify-center text-primary-600 font-bold">
                                {{ item.nomComplet ? item.nomComplet.charAt(0) : '?' }}
                            </div>
                        </div>
                        <div class="ml-4">
                            <div class="text-sm font-medium text-secondary-900">
                                {{ item.nomComplet }}
                            </div>
                            <div class="text-sm text-secondary-500">
                                {{ item.age }} ans
                            </div>
                        </div>
                    </div>
                </template>

                <template #col-dateCreation="{ item }">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-sm font-medium bg-secondary-100 text-secondary-800">
                        {{ item.dateCreation }}
                    </span>
                </template>
                
                <template #col-temperature="{ item }">
                    <span :class="[
                        Number(item.temperature) > 37.5 ? 'text-red-600 font-bold' : 'text-secondary-900',
                        'font-medium'
                    ]">
                        {{ item.temperature }} °C
                    </span>
                </template>
            </DataTable>
        </div>
    </AuthenticatedLayout>
</template>
