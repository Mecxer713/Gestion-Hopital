<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DataTable from '@/Components/DataTable.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import { aujourdhui, date, montant } from '@/format';

const props = defineProps({ items: Object, devise: String, filters: { type: Object, default: () => ({}) } });

const search = ref(props.filters.search || '');
let minuterie;
watch(search, (value) => {
    clearTimeout(minuterie);
    minuterie = setTimeout(() => router.get(route('produits.index'), { search: value || undefined }, { preserveState: true, preserveScroll: true, replace: true }), 300);
});

const columns = [
    { key: 'designation_prod', label: 'Désignation' },
    { key: 'unite_mesure', label: 'Unité de Mesure' },
    { key: 'quantite', label: 'En Stock' },
    { key: 'date_expiration', label: 'Prochaine péremption' },
    { key: 'prix_unitaire', label: 'Prix Unitaire' },
];

const deleteItem = (id) => {
    if (confirm('Voulez-vous vraiment supprimer ce produit ?')) {
        router.delete(route('produits.destroy', id));
    }
};
</script>

<template>
    <Head title="Produits" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <h2 class="font-bold text-2xl text-secondary-900 tracking-tight">
                    Gestion des Produits
                </h2>
                <Link v-peut="'produits.create'" :href="route('produits.create')" class="inline-flex items-center justify-center px-4 py-2.5 border border-transparent shadow-sm text-sm font-medium rounded-xl text-white bg-primary-600 hover:bg-primary-700 transition-colors focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary-500">
                    <svg class="-ml-1 mr-2 h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    Nouveau Produit
                </Link>
            </div>
        </template>

        <div class="max-w-7xl mx-auto py-10 sm:px-6 lg:px-8">
            <DataTable 
                :columns="columns" 
                :data="items"
                editRoute="produits.edit"
                deleteRoute="produits.destroy"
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
                            placeholder="Rechercher un produit..."
                        >
                    </div>
                </template>
                
                <template #col-designation_prod="{ item }">
                    <div class="flex items-center">
                        <div class="flex-shrink-0 h-10 w-10">
                            <div class="h-10 w-10 rounded-xl bg-accent-100 flex items-center justify-center text-accent-600 font-bold">
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                                </svg>
                            </div>
                        </div>
                        <div class="ml-4">
                            <div class="text-sm font-medium text-secondary-900">
                                {{ item.designation_prod }}
                            </div>
                            <div class="text-xs text-secondary-500">
                                ID: {{ item.id_prod }}
                            </div>
                        </div>
                    </div>
                </template>

                <template #col-quantite="{ item }">
                    <span :class="[
                        Number(item.quantite) <= Number(item.seuil_min) ? 'text-red-600 font-bold' : 'text-secondary-900',
                        'font-medium'
                    ]">
                        {{ item.quantite || 0 }}
                    </span>
                </template>

                <template #col-date_expiration="{ item }">
                    <span :class="{ 'font-bold text-red-600': Number(item.quantite) && item.date_expiration < aujourdhui() }">{{ date(item.date_expiration) }}</span>
                </template>

                <template #actions="{ item }">
                    <Link :href="route('produits.stock', item.id)" class="inline-flex items-center rounded-lg bg-emerald-50 px-3 py-2 text-xs font-medium text-emerald-700 hover:bg-emerald-100">Lots et inventaire</Link>
                </template>

                <template #col-prix_unitaire="{ item }">
                    <span class="font-medium text-secondary-900">{{ montant(item.prix_unitaire, devise) }}</span>
                </template>
                
                <template #col-unite_mesure="{ item }">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-secondary-100 text-secondary-800">
                        {{ item.unite_mesure }}
                    </span>
                </template>
            </DataTable>
        </div>
    </AuthenticatedLayout>
</template>