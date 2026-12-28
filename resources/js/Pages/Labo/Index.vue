<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DataTable from '@/Components/DataTable.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import Bouton from '@/Components/Bouton.vue';
import { Plus } from 'lucide-vue-next';

const props = defineProps({
    examens: {
        type: Object,
        required: true,
    }
});

const columns = [
    { key: 'num_examen', label: 'N° Examen' },
    { key: 'patient', label: 'Patient' },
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
                <div class="flex gap-2">
                <Bouton v-if="$page.props.auth.user.roles.some((r) => ['SuperAdmin', 'Admin', 'Médecin'].includes(r))" variante="neutre" :href="route('modeles-examen.index')">Modèles</Bouton>
                <Link :href="route('labo.create')" class="inline-flex items-center justify-center px-4 py-2.5 border border-transparent shadow-sm text-sm font-medium rounded-xl text-white bg-primary-600 hover:bg-primary-700 transition-colors">
                    <Plus class="-ml-1 mr-2 h-5 w-5" />
                    Nouvel Examen
                </Link>
                </div>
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
                <template #actions="{ item }">
                    <a v-if="item.statut === 'Terminé'" :href="route('labo.pdf', item.id)" target="_blank" rel="noopener" class="inline-flex items-center rounded-lg bg-emerald-50 px-3 py-2 text-xs font-medium text-emerald-700 hover:bg-emerald-100">Compte rendu</a>
                </template>
                <template #col-patient="{ item }">
                    {{ item.patient?.nom_pat ?? 'N/A' }}
                </template>
            </DataTable>
        </div>
    </AuthenticatedLayout>
</template>
