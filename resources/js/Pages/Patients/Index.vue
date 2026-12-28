<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DataTable from '@/Components/DataTable.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref, watch } from 'vue';

const props = defineProps({
    patients: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
});

const search = ref(props.filters.search || '');
let minuterie;

watch(search, (value) => {
    clearTimeout(minuterie);
    minuterie = setTimeout(() => {
        router.get(route('patients.index'), value ? { search: value } : {}, { preserveState: true, preserveScroll: true, replace: true });
    }, 300);
});

const columns = [
    { key: 'num_dossier', label: 'Dossier' },
    { key: 'nom_pat', label: 'Patient' },
    { key: 'type_pat', label: 'Catégorie' },
    { key: 'tel_pat', label: 'Contact' },
    { key: 'adresse_pat', label: 'Adresse' },
];

const deletePatient = (id) => {
    if (confirm('Voulez-vous vraiment supprimer ce patient ?')) {
        router.delete(route('patients.destroy', id));
    }
};
</script>

<template>
    <Head title="Gestion des Patients" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <h2 class="font-bold text-2xl text-secondary-900 tracking-tight">
                    Gestion des Patients
                </h2>
                <div class="flex space-x-3">
                    <Link v-if="$page.props.auth.user.roles.some(r => ['SuperAdmin', 'Admin'].includes(r))" :href="route('patients.qualite')" class="inline-flex items-center justify-center px-4 py-2.5 border border-secondary-300 shadow-sm text-sm font-medium rounded-xl text-secondary-700 bg-white hover:bg-secondary-50 transition-colors">
                        Doublons et liens
                    </Link>
                    <a :href="route('patients.export')" class="inline-flex items-center justify-center px-4 py-2.5 border border-secondary-300 shadow-sm text-sm font-medium rounded-xl text-secondary-700 bg-white hover:bg-secondary-50 transition-colors focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary-500">
                        <svg class="-ml-1 mr-2 h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                        </svg>
                        Exporter
                    </a>
                    <Link :href="route('patients.create')" class="inline-flex items-center justify-center px-4 py-2.5 border border-transparent shadow-sm text-sm font-medium rounded-xl text-white bg-primary-600 hover:bg-primary-700 transition-colors focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary-500">
                        <svg class="-ml-1 mr-2 h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                        </svg>
                        Nouveau Patient
                    </Link>
                </div>
            </div>
        </template>

        <div class="max-w-7xl mx-auto py-10 sm:px-6 lg:px-8">
            <DataTable 
                :columns="columns" 
                :data="patients"
                editRoute="patients.edit"
                :deleteRoute="$page.props.auth.user.roles.some(r => ['SuperAdmin', 'Admin'].includes(r)) ? 'patients.destroy' : ''"
                @delete="deletePatient"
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
                            class="focus:ring-primary-500 focus:border-primary-500 block w-full rounded-xl pl-10 py-2.5 sm:text-sm border-secondary-200" 
                            placeholder="Rechercher un patient..."
                        >
                    </div>
                </template>

                <template #col-num_dossier="{ item }">
                    <Link :href="route('patients.show', item.id)" class="font-mono font-semibold text-primary-700 hover:underline">{{ item.num_dossier }}</Link>
                </template>

                <!-- Custom rendering for patient name -->
                <template #col-nom_pat="{ item }">
                    <div class="flex items-center">
                        <div class="flex-shrink-0 h-10 w-10">
                            <div class="h-10 w-10 rounded-full bg-primary-100 flex items-center justify-center text-primary-600 font-bold">
                                {{ item.nom_pat.charAt(0) }}
                            </div>
                        </div>
                        <div class="ml-4">
                            <div class="text-sm font-medium text-secondary-900">
                                <Link :href="route('patients.show', item.id)" class="hover:underline">{{ item.nom_pat }}</Link>
                            </div>
                            <div class="text-sm text-secondary-500">
                                {{ item.age_pat }} ans
                            </div>
                        </div>
                    </div>
                </template>

                <!-- Custom rendering for category -->
                <template #col-type_pat="{ item }">
                    <span :class="[
                        item.type_pat === 'Abonné' ? 'bg-emerald-50 text-emerald-700 ring-emerald-600/20' : 'bg-secondary-50 text-secondary-700 ring-secondary-600/20',
                        'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium ring-1 ring-inset'
                    ]">
                        {{ item.type_pat }}
                    </span>
                    <div v-if="item.entreprise" class="text-xs text-secondary-500 mt-1">
                        {{ item.entreprise }}
                    </div>
                </template>
            </DataTable>
        </div>
    </AuthenticatedLayout>
</template>
