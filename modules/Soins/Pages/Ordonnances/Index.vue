<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import BoutonLigne from '@/Components/BoutonLigne.vue';
import DataTable from '@/Components/DataTable.vue';
import Imprimer from '@/Components/Imprimer.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { date, montant } from '@/format';
import { peutRoute } from '@/droits';

const props = defineProps({
    devise: String,
    ordonnances: {
        type: Object,
        required: true,
    },
    outils: Object,
});

const columns = [
    { key: 'num_ordonnance', label: 'N° Ordonnance' },
    { key: 'nom_malade', label: 'Patient' },
    { key: 'nom_medecin', label: 'Médecin' },
    { key: 'datedes', label: 'Date' },
    { key: 'prix_tot', label: 'Prix Total' },
    { key: 'valide_le', label: 'État' },
];

const valider = (o) => {
    if (confirm(`Valider l'ordonnance ${o.num_ordonnance} et la transmettre à la pharmacie ? Elle ne changera plus.`)) router.post(route('ordonnances.valider', o.id), {}, { preserveScroll: true });
};

const deleteItem = (id) => {
    if (confirm('Voulez-vous vraiment supprimer cette ordonnance ?')) {
        router.delete(route('ordonnances.destroy', id));
    }
};
</script>

<template>
    <Head title="Ordonnances" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <h2 class="font-bold text-2xl text-secondary-900 tracking-tight">
                    Ordonnances (Prescriptions)
                </h2>
                <Link v-peut="'ordonnances.create'" :href="route('ordonnances.create')" class="inline-flex items-center justify-center px-4 py-2.5 border border-transparent shadow-sm text-sm font-medium rounded-xl text-white bg-primary-600 hover:bg-primary-700 transition-colors focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary-500">
                    <svg class="-ml-1 mr-2 h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    Nouvelle Ordonnance
                </Link>
            </div>
        </template>

        <div class="max-w-7xl mx-auto py-10 sm:px-6 lg:px-8">
            <DataTable 
                :columns="columns"
                :outils="outils" 
                :data="ordonnances"
                editRoute="ordonnances.edit"
                deleteRoute="ordonnances.destroy"
                @delete="deleteItem"
            >
                
                <template #col-num_ordonnance="{ item }">
                    <span class="font-mono text-sm font-semibold text-primary-700 bg-primary-50 px-2.5 py-0.5 rounded-md border border-primary-200">
                        {{ item.num_ordonnance }}
                    </span>
                </template>
                
                <template #col-nom_malade="{ item }">
                    <div class="flex items-center">
                        <div class="flex-shrink-0 h-10 w-10">
                            <div class="h-10 w-10 rounded-full bg-emerald-100 flex items-center justify-center text-emerald-600 font-bold">
                                {{ item.nom_malade ? item.nom_malade.charAt(0) : '?' }}
                            </div>
                        </div>
                        <div class="ml-4">
                            <div class="text-sm font-medium text-secondary-900">
                                {{ item.nom_malade }}
                            </div>
                            <div class="text-xs text-secondary-500">
                                {{ item.age }} ans • {{ item.sexe }}
                            </div>
                        </div>
                    </div>
                </template>

                <template #col-datedes="{ item }">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-sm font-medium bg-secondary-100 text-secondary-800">
                        {{ date(item.datedes) }}
                    </span>
                </template>
                
                <template #col-nom_medecin="{ item }">
                    <div class="flex items-center text-sm font-medium text-secondary-900">
                        <svg class="mr-1.5 h-4 w-4 text-primary-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                        </svg>
                        {{ item.nom_medecin }}
                    </div>
                </template>

                <template #col-prix_tot="{ item }">
                    <span class="font-semibold text-emerald-600">
                        {{ montant(item.prix_tot, devise) }}
                    </span>
                </template>

                <template #col-valide_le="{ item }">
                    <span class="rounded-full px-2.5 py-0.5 text-xs font-medium" :class="item.valide_le ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800'">{{ item.valide_le ? 'Validée' : 'Brouillon' }}</span>
                </template>

                <template #actions="{ item }">
                    <BoutonLigne v-if="!item.valide_le && peutRoute('ordonnances.valider')" action="valider" titre="Valider et signer" @click="valider(item)" />
                    <BoutonLigne action="pdf" externe target="_blank" :href="route('ordonnances.pdf', item.id)" />
                    <Imprimer v-if="peutRoute('ordonnances.pdf')" genre="document" type="ordonnance" :id="item.id" texte="Imprimer" />
                </template>
            </DataTable>
        </div>
    </AuthenticatedLayout>
</template>
