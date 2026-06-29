<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DataTable from '@/Components/DataTable.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({
    rendezvous: Object,
});

const search = ref('');

const columns = [
    { key: 'date_heure', label: 'Date et Heure' },
    { key: 'patient.nom_patient', label: 'Patient' },
    { key: 'medecin.name', label: 'Médecin' },
    { key: 'motif', label: 'Motif' },
    { key: 'statut', label: 'Statut' },
];

const deleteItem = (id) => {
    if (confirm('Voulez-vous annuler ce rendez-vous ?')) {
        router.delete(route('rendezvous.destroy', id));
    }
};
</script>

<template>
    <Head title="Agenda" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <h2 class="font-bold text-2xl text-secondary-900 tracking-tight">Agenda (Rendez-vous)</h2>
                <Link :href="route('rendezvous.create')" class="inline-flex items-center px-4 py-2 border border-transparent shadow-sm text-sm font-medium rounded-xl text-white bg-primary-600 hover:bg-primary-700">
                    Nouveau Rendez-vous
                </Link>
            </div>
        </template>

        <div class="max-w-7xl mx-auto py-10 sm:px-6 lg:px-8">
            <DataTable 
                :columns="columns" 
                :data="rendezvous"
                deleteRoute="rendezvous.destroy"
                @delete="deleteItem"
            >
                <template #col-date_heure="{ item }">
                    <span class="font-bold text-secondary-900">
                        {{ new Date(item.date_heure).toLocaleString('fr-FR', { dateStyle: 'medium', timeStyle: 'short' }) }}
                    </span>
                </template>

                <template #col-patient.nom_patient="{ item }">
                    {{ item.patient ? item.patient.nom_patient : 'N/A' }}
                </template>

                <template #col-medecin.name="{ item }">
                    Dr. {{ item.medecin ? item.medecin.name : 'N/A' }}
                </template>
                
                <template #col-statut="{ item }">
                    <span v-if="item.statut === 'Planifié'" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800 border border-blue-200">
                        {{ item.statut }}
                    </span>
                    <span v-else-if="item.statut === 'Terminé'" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-emerald-100 text-emerald-800 border border-emerald-200">
                        {{ item.statut }}
                    </span>
                    <span v-else class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-rose-100 text-rose-800 border border-rose-200">
                        {{ item.statut }}
                    </span>
                </template>
            </DataTable>
        </div>
    </AuthenticatedLayout>
</template>
