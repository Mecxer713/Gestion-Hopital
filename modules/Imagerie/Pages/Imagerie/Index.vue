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
import { date, teinte } from '@/format';

const props = defineProps({ demandes: Object, filters: Object });
const filtre = reactive({ search: props.filters.search || '', statut: props.filters.statut || '' });
const filtrer = () => router.get(route('imagerie.index'), Object.fromEntries(Object.entries(filtre).filter(([, v]) => v)), { preserveState: true });
const colonnes = [{ key: 'num_demande', label: 'Demande' }, { key: 'created_at', label: 'Date' }, { key: 'patient', label: 'Patient' }, { key: 'examen', label: 'Examen' }, { key: 'images_count', label: 'Fichiers', droite: true }, { key: 'statut', label: 'Statut' }];
</script>

<template>
    <PageModule titre="Imagerie" sous-titre="Radiographies, échographies, scanners et leurs comptes rendus.">
        <template #actions><Bouton :href="route('imagerie.create')">Nouvelle demande</Bouton></template>
        <Carte>
            <form class="mb-5 grid items-end gap-4 sm:grid-cols-4" @submit.prevent="filtrer">
                <Champ id="search" v-model="filtre.search" class="sm:col-span-2" label="Patient ou numéro" />
                <Champ id="statut" v-model="filtre.statut" type="select" label="Statut" :options="[{ value: '', label: 'Tous' }, 'Demandé', 'Réalisé', 'Interprété']" />
                <Bouton type="submit">Chercher</Bouton>
            </form>
            <TableauSimple :colonnes="colonnes" :lignes="demandes.data" vide="Aucune demande.">
                <template #num_demande="{ ligne }"><Link class="font-medium text-primary-600 hover:underline" :href="route('imagerie.show', ligne.id)">{{ ligne.num_demande }}</Link><span v-if="ligne.urgent && ligne.statut !== 'Interprété'" class="ml-2 rounded-full bg-danger-100 px-2 py-0.5 text-xs font-semibold text-danger-700">Urgent</span></template>
                <template #created_at="{ ligne }">{{ date(ligne.created_at) }}</template>
                <template #patient="{ ligne }">{{ ligne.patient?.nom_pat }}</template>
                <template #examen="{ ligne }">{{ ligne.modalite }}, {{ ligne.region }}</template>
                <template #statut="{ ligne }"><span class="rounded-full px-2.5 py-0.5 text-xs font-medium" :class="teinte(ligne.statut)">{{ ligne.statut }}</span></template>
            </TableauSimple>
            <Pagination :page="demandes" />
        </Carte>
    </PageModule>
</template>
