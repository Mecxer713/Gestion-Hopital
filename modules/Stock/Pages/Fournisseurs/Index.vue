<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DataTable from '@/Components/DataTable.vue';
import { Head, Link, router } from '@inertiajs/vue3';

const props = defineProps({
    fournisseurs: {
        type: Object,
        required: true,
    },
    outils: Object,
});

const columns = [
    { key: 'nom_four', label: 'Nom du Fournisseur' },
    { key: 'telephone', label: 'Téléphone' },
    { key: 'adresse', label: 'Adresse' },
    { key: 'dateCreation', label: 'Date d\'Enregistrement' },
];

const deleteItem = (id) => {
    if (confirm('Voulez-vous vraiment supprimer ce fournisseur ?')) {
        router.delete(route('fournisseurs.destroy', id));
    }
};
</script>

<template>
    <Head title="Fournisseurs" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <h2 class="font-bold text-2xl text-secondary-900 tracking-tight">
                    Fournisseurs (Pharmacie)
                </h2>
                <Link v-peut="'fournisseurs.create'" :href="route('fournisseurs.create')" class="inline-flex items-center justify-center px-4 py-2.5 border border-transparent shadow-sm text-sm font-medium rounded-xl text-white bg-primary-600 hover:bg-primary-700 transition-colors focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary-500">
                    <svg class="-ml-1 mr-2 h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    Nouveau Fournisseur
                </Link>
            </div>
        </template>

        <div class="max-w-7xl mx-auto py-10 sm:px-6 lg:px-8">
            <DataTable 
                :columns="columns"
                :outils="outils" 
                :data="fournisseurs"
                editRoute="fournisseurs.edit"
                deleteRoute="fournisseurs.destroy"
                @delete="deleteItem"
            >
                
                <template #col-nom_four="{ item }">
                    <div class="flex items-center">
                        <div class="flex-shrink-0 h-10 w-10">
                            <div class="h-10 w-10 rounded-full bg-accent-100 flex items-center justify-center text-accent-600 font-bold">
                                {{ item.nom_four ? item.nom_four.charAt(0).toUpperCase() : 'F' }}
                            </div>
                        </div>
                        <div class="ml-4">
                            <div class="text-sm font-bold text-secondary-900">
                                {{ item.nom_four }}
                            </div>
                        </div>
                    </div>
                </template>

                <template #col-telephone="{ item }">
                    <a :href="'tel:' + item.telephone" class="text-primary-600 hover:text-primary-800 transition-colors">
                        {{ item.telephone }}
                    </a>
                </template>

                <template #col-adresse="{ item }">
                    <span class="text-sm text-secondary-600 truncate max-w-xs inline-block" :title="item.adresse">
                        {{ item.adresse }}
                    </span>
                </template>

                <template #col-dateCreation="{ item }">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-sm font-medium bg-secondary-100 text-secondary-800">
                        {{ new Date(item.dateCreation).toLocaleDateString('fr-FR') }}
                    </span>
                </template>
            </DataTable>
        </div>
    </AuthenticatedLayout>
</template>
