<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { Link, router } from '@inertiajs/vue3';
import { reactive } from 'vue';
import Bouton from '@/Components/Bouton.vue';
import Carte from '@/Components/Carte.vue';
import Champ from '@/Components/Champ.vue';
import PageModule from '@/Components/PageModule.vue';
import Pagination from '@/Components/Pagination.vue';
import TableauSimple from '@/Components/TableauSimple.vue';
import { dateHeure } from '@/format';

const props = defineProps({ acces: Object, filters: Object });
const filtre = reactive({ search: props.filters.search || '', du: props.filters.du || '', au: props.filters.au || '' });
const filtrer = () => router.get(route('confidentialite.index'), Object.fromEntries(Object.entries(filtre).filter(([, v]) => v)), { preserveState: true });
const colonnes = [{ key: 'le', label: 'Date' }, { key: 'acteur', label: 'Qui' }, { key: 'role', label: 'Rôle' }, { key: 'action', label: 'Action' }, { key: 'objet', label: 'Sur' }, { key: 'patient', label: 'Patient' }, { key: 'ip', label: 'Adresse IP' }];
</script>

<template>
    <PageModule titre="Accès aux dossiers" sous-titre="Chaque ouverture et chaque modification du dossier d'un patient. Ce journal ne peut pas être modifié.">
        <Carte>
            <form class="mb-5 grid items-end gap-4 sm:grid-cols-5" @submit.prevent="filtrer">
                <Champ id="search" v-model="filtre.search" class="sm:col-span-2" label="Agent, patient ou dossier" />
                <Champ id="du" v-model="filtre.du" type="date" label="Du" />
                <Champ id="au" v-model="filtre.au" type="date" label="Au" />
                <Bouton type="submit">Chercher</Bouton>
            </form>
            <TableauSimple :colonnes="colonnes" :lignes="acces.data" vide="Aucun accès trouvé.">
                <template #le="{ ligne }">{{ dateHeure(ligne.le) }}</template>
                <template #patient="{ ligne }"><Link class="text-primary-600 hover:underline" :href="route('confidentialite.show', ligne.patient_id)">{{ ligne.patient?.nom_pat }}</Link> <span class="text-secondary-500">{{ ligne.patient?.num_dossier }}</span></template>
            </TableauSimple>
            <Pagination :page="acces" />
        </Carte>
    </PageModule>
</template>
