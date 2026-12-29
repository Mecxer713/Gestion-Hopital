<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import BoutonLigne from '@/Components/BoutonLigne.vue';
import DataTable from '@/Components/DataTable.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import Bouton from '@/Components/Bouton.vue';
import { Plus } from 'lucide-vue-next';

const props = defineProps({
    examens: {
        type: Object,
        required: true,
    },
    outils: Object,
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
                <Bouton variante="neutre" :href="route('modeles-examen.index')">Modèles</Bouton>
                <Link v-peut="'labo.create'" :href="route('labo.create')" class="inline-flex items-center justify-center px-4 py-2.5 border border-transparent shadow-sm text-sm font-medium rounded-xl text-white bg-primary-600 hover:bg-primary-700 transition-colors">
                    <Plus class="-ml-1 mr-2 h-5 w-5" />
                    Nouvel Examen
                </Link>
                </div>
            </div>
        </template>

        <div class="max-w-7xl mx-auto py-10 sm:px-6 lg:px-8">
            <DataTable 
                :columns="columns"
                :outils="outils" 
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
                    <BoutonLigne v-if="item.valide_le" action="pdf" titre="Compte rendu en PDF" externe target="_blank" rel="noopener" :href="route('labo.pdf', item.id)" />
                </template>
                <template #col-num_examen="{ item }">{{ item.num_examen }}<span v-if="item.urgent && !item.valide_le" class="ml-2 rounded-full bg-danger-50 px-2 py-0.5 text-xs font-semibold text-danger-700">Urgent</span></template>
                <template #col-patient="{ item }">
                    {{ item.patient?.nom_pat ?? 'N/A' }}
                </template>
            </DataTable>
        </div>
    </AuthenticatedLayout>
</template>
