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
    { key: 'noms', label: 'Nom Complet' },
    { key: 'categorie', label: 'Catégorie' },
    { key: 'telephone', label: 'Téléphone' },
    { key: 'adresse', label: 'Adresse' },
    { key: 'dateCreation', label: 'Date Embauche' },
];

const deleteItem = (id) => {
    if (confirm('Voulez-vous vraiment supprimer cet agent ?')) {
        router.delete(route('agents.destroy', id));
    }
};
</script>

<template>
    <Head title="Agents" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <h2 class="font-bold text-2xl text-secondary-900 tracking-tight">
                    Gestion des Agents
                </h2>
                <Link v-peut="'agents.create'" :href="route('agents.create')" class="inline-flex items-center justify-center px-4 py-2.5 border border-transparent shadow-sm text-sm font-medium rounded-xl text-white bg-primary-600 hover:bg-primary-700 transition-colors focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary-500">
                    <svg class="-ml-1 mr-2 h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    Nouvel Agent
                </Link>
            </div>
        </template>

        <div class="max-w-7xl mx-auto py-10 sm:px-6 lg:px-8">
            <div v-if="$page.props.flash?.identifiants" class="mb-6 rounded-2xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-900" role="status">
                <p class="font-bold">Compte créé : notez ces identifiants, ils ne seront plus affichés.</p>
                <p class="mt-2">E-mail : <span class="font-mono select-all">{{ $page.props.flash.identifiants.email }}</span></p>
                <p>Mot de passe provisoire : <span class="font-mono select-all">{{ $page.props.flash.identifiants.mot_de_passe }}</span></p>
            </div>

            <DataTable 
                :columns="columns"
                :outils="outils" 
                :data="items"
                editRoute="agents.edit"
                deleteRoute="agents.destroy"
                @delete="deleteItem"
            >
                
                <template #col-noms="{ item }">
                    <div class="flex items-center">
                        <div class="flex-shrink-0 h-10 w-10">
                            <div class="h-10 w-10 rounded-full bg-emerald-100 flex items-center justify-center text-emerald-600 font-bold">
                                {{ item.noms ? item.noms.charAt(0) : 'A' }}
                            </div>
                        </div>
                        <div class="ml-4">
                            <div class="text-sm font-medium text-secondary-900">
                                {{ item.noms }}
                            </div>
                            <div class="text-sm text-secondary-500">
                                {{ item.qualification }}
                            </div>
                        </div>
                    </div>
                </template>

                <template #col-categorie="{ item }">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-primary-50 text-primary-700 ring-1 ring-inset ring-primary-600/20">
                        {{ item.categorie || 'Agent' }}
                    </span>
                </template>
            </DataTable>
        </div>
    </AuthenticatedLayout>
</template>