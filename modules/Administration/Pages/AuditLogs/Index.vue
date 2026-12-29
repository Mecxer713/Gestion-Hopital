<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DataTable from '@/Components/DataTable.vue';
import { Head, Link } from '@inertiajs/vue3';

const props = defineProps({
    logs: Object,
    outils: Object,
});

const columns = [
    { key: 'created_at', label: 'Date' },
    { key: 'causer', label: 'Utilisateur' },
    { key: 'description', label: 'Action' },
    { key: 'subject_type', label: 'Cible' },
    { key: 'subject_id', label: 'ID Cible' },
];
</script>

<template>
    <Head title="Journal d'Audit" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="font-bold text-2xl text-secondary-900 tracking-tight">Journal des Activités (Audit)</h2>
        </template>

        <div class="max-w-7xl mx-auto py-10 sm:px-6 lg:px-8">
            <DataTable 
                :columns="columns"
                :outils="outils" 
                :data="logs"
                :actions="false"
            >
                <template #col-created_at="{ item }">
                    <span class="text-sm text-secondary-600">
                        {{ new Date(item.created_at).toLocaleString('fr-FR') }}
                    </span>
                </template>

                <template #col-causer="{ item }">
                    <div class="font-medium text-secondary-900">
                        {{ item.causer ? item.causer.name : 'Système' }}
                    </div>
                </template>

                <template #col-description="{ item }">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium"
                          :class="{
                              'bg-primary-100 text-primary-800': item.description === 'created',
                              'bg-amber-100 text-amber-800': item.description === 'updated',
                              'bg-rose-100 text-rose-800': item.description === 'deleted',
                          }">
                        {{ { created: 'Création', updated: 'Modification', deleted: 'Suppression' }[item.description] || item.description }}
                    </span>
                </template>

                <template #col-subject_type="{ item }">
                    <span class="text-sm text-secondary-500 font-mono">
                        {{ item.subject_type ? item.subject_type.split('\\').pop() : '-' }}
                    </span>
                </template>
            </DataTable>
        </div>
    </AuthenticatedLayout>
</template>
