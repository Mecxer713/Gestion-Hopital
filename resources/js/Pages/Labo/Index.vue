<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DataTable from '@/Components/DataTable.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import { Plus } from 'lucide-vue-next';

const props = defineProps({
    examens: {
        type: Object,
        required: true,
    }
});

const search = ref('');

const columns = [
    { key: 'num_examen', label: 'N° Examen' },
    { key: 'patient.nom', label: 'Patient' },
    { key: 'type_examen', label: 'Type' },
    { key: 'statut', label: 'Statut' },
    { key: 'created_at', label: 'Date' },
];

const deleteItem = (id) => {
    if (confirm('Voulez-vous vraiment supprimer cet examen ?')) {
        router.delete(route('labo.destroy', id));
    }
};
</script>

<template>
    <Head title="Laboratoire" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <h2 class="font-bold text-2xl text-secondary-900 tracking-tight">
                    Laboratoire
                </h2>
                <Link :href="route('labo.create')" class="inline-flex items-center justify-center px-4 py-2.5 border border-transparent shadow-sm text-sm font-medium rounded-xl text-white bg-primary-600 hover:bg-primary-700 transition-colors">
                    <Plus class="-ml-1 mr-2 h-5 w-5" />
                    Nouvel Examen
                </Link>
            </div>
        </template>

        <div class="max-w-7xl mx-auto py-10 sm:px-6 lg:px-8">
            <DataTable 
                :columns="columns" 
                :data="examens"
                editRoute="labo.edit"
                deleteRoute="labo.destroy"
                @delete="deleteItem"
            >
                <!-- Custom rendering can be added here similar to other modules -->
                <template #col-created_at="{ item }">
                    {{ new Date(item.created_at).toLocaleDateString('fr-FR') }}
                </template>
                <template #col-patient.nom="{ item }">
                    {{ item.patient ? item.patient.nom + ' ' + (item.patient.post_nom || '') : 'N/A' }}
                </template>
            </DataTable>
        </div>
    </AuthenticatedLayout>
</template>
