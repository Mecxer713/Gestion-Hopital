<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DataTable from '@/Components/DataTable.vue';
import Bouton from '@/Components/Bouton.vue';
import Champ from '@/Components/Champ.vue';
import Modal from '@/Components/Modal.vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { ref } from 'vue';
import { CreditCard, LogOut } from 'lucide-vue-next';

const props = defineProps({
    hebergements: {
        type: Object,
        required: true,
    },
    issues: Array,
});

const search = ref('');
const peutFacturer = usePage().props.auth.user.roles.some((r) => ['SuperAdmin', 'Admin', 'Comptable', 'Réceptionniste'].includes(r));

const columns = [
    { key: 'dateCreation', label: 'Date d\'Entrée' },
    { key: 'nomComplet', label: 'Patient' },
    { key: 'numF', label: 'Fiche' },
    { key: 'numero', label: 'Chambre' },
    { key: 'motif', label: 'Motif' },
    { key: 'dateSortie', label: 'Sortie' },
];

const sortant = ref(null);
const sortie = useForm({ issue: '' });
const enregistrerSortie = (item) => {
    sortie.reset();
    sortie.clearErrors();
    sortant.value = item;
};
const confirmerSortie = () => sortie.patch(route('hebergements.sortie', sortant.value.id), { preserveScroll: true, onSuccess: () => { sortant.value = null; } });

const deleteItem = (id) => {
    if (confirm('Voulez-vous vraiment annuler cet hébergement ?')) {
        router.delete(route('hebergements.destroy', id));
    }
};
</script>

<template>
    <Head title="Hébergements" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <h2 class="font-bold text-2xl text-secondary-900 tracking-tight">
                    Hébergements (Admissions)
                </h2>
                <Link :href="route('hebergements.create')" class="inline-flex items-center justify-center px-4 py-2.5 border border-transparent shadow-sm text-sm font-medium rounded-xl text-white bg-primary-600 hover:bg-primary-700 transition-colors focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary-500">
                    <svg class="-ml-1 mr-2 h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    Nouvelle Admission
                </Link>
            </div>
        </template>

        <div class="max-w-7xl mx-auto py-10 sm:px-6 lg:px-8">
            <DataTable 
                :columns="columns" 
                :data="hebergements"
                editRoute="hebergements.edit"
                deleteRoute="hebergements.destroy"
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
                            placeholder="Rechercher une admission..."
                        >
                    </div>
                </template>

                <template #col-dateCreation="{ item }">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-sm font-medium bg-secondary-100 text-secondary-800">
                        {{ new Date(item.dateCreation).toLocaleDateString('fr-FR') }}
                    </span>
                </template>
                
                <template #col-nomComplet="{ item }">
                    <div class="font-medium text-secondary-900">
                        {{ item.nomComplet }}
                    </div>
                </template>

                <template #col-numF="{ item }">
                    <span class="font-mono text-sm text-secondary-500">
                        {{ item.numF }}
                    </span>
                </template>

                <template #col-numero="{ item }">
                    <div class="flex items-center">
                        <svg class="mr-1.5 h-4 w-4 text-indigo-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                        </svg>
                        <span class="font-bold text-indigo-700">Chambre {{ item.numero }}</span>
                        <span class="ml-2 text-xs text-secondary-500 truncate max-w-[100px]" :title="item.localisation">({{ item.localisation }})</span>
                    </div>
                </template>

                <template #col-motif="{ item }">
                    <span class="text-sm text-secondary-600 truncate max-w-xs inline-block" :title="item.motif">
                        {{ item.motif }}
                    </span>
                </template>

                <template #col-dateSortie="{ item }">
                    <span v-if="item.dateSortie" class="text-sm text-secondary-600">{{ new Date(item.dateSortie).toLocaleDateString('fr-FR') }}</span>
                    <span v-else class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-medium bg-emerald-100 text-emerald-800">Présent</span>
                </template>

                <template #actions="{ item }">
                    <button
                        v-if="!item.dateSortie"
                        type="button"
                        title="Enregistrer la sortie"
                        class="inline-flex items-center justify-center p-2 rounded-lg text-emerald-700 bg-emerald-50 hover:bg-emerald-100 transition-colors"
                        @click="enregistrerSortie(item)"
                    >
                        <LogOut class="w-4 h-4" />
                    </button>
                    <button
                        v-else-if="!item.facture && peutFacturer"
                        type="button"
                        title="Facturer le séjour"
                        aria-label="Facturer le séjour"
                        class="inline-flex items-center justify-center p-2 rounded-lg text-amber-700 bg-amber-50 hover:bg-amber-100 transition-colors"
                        @click="router.post(route('hebergements.facturer', item.id))"
                    >
                        <CreditCard class="w-4 h-4" />
                    </button>
                </template>
            </DataTable>
        </div>
        <Modal :show="!!sortant" max-width="md" @close="sortant = null">
            <form v-if="sortant" class="space-y-5 p-6" @submit.prevent="confirmerSortie">
                <h3 class="text-lg font-bold text-secondary-900">Sortie de {{ sortant.nomComplet }}</h3>
                <Champ id="issue" v-model="sortie.issue" type="select" label="Issue du séjour" required :options="[{ value: '', label: 'Choisir' }, ...issues]" :error="sortie.errors.issue" />
                <p class="text-sm text-secondary-500">Le lit sera libéré et la facture du séjour préparée.</p>
                <div class="flex justify-end gap-3"><Bouton variante="neutre" @click="sortant = null">Annuler</Bouton><Bouton type="submit" :disabled="sortie.processing">Enregistrer la sortie</Bouton></div>
            </form>
        </Modal>
    </AuthenticatedLayout>
</template>
