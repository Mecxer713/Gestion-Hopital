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

const props = defineProps({ visites: Object, filters: Object, services: Array });
const filtre = reactive({ search: props.filters.search || '', service: props.filters.service ? Number(props.filters.service) : null, statut: props.filters.statut || 'En cours' });
const filtrer = () => router.get(route('admissions.index'), Object.fromEntries(Object.entries(filtre).filter(([, v]) => v)), { preserveState: true });
const colonnes = [{ key: 'arrivee_le', label: 'Arrivée' }, { key: 'numero', label: 'Visite' }, { key: 'patient', label: 'Patient' }, { key: 'type', label: 'Type' }, { key: 'service', label: 'Service' }, { key: 'medecin', label: 'Médecin' }, { key: 'motif', label: 'Motif' }];
</script>

<template>
    <PageModule titre="Admissions" sous-titre="Les patients présents, de l'accueil à la sortie.">
        <template #actions><Bouton :href="route('admissions.create')">Admettre un patient</Bouton></template>
        <Carte>
            <form class="mb-5 grid items-end gap-4 sm:grid-cols-5" @submit.prevent="filtrer">
                <Champ id="search" v-model="filtre.search" class="sm:col-span-2" label="Patient, dossier ou visite" />
                <Champ id="service" v-model="filtre.service" type="select" label="Service" :options="[{ value: null, label: 'Tous' }, ...services]" />
                <Champ id="statut" v-model="filtre.statut" type="select" label="Statut" :options="['En cours', 'Terminée', 'Annulée']" />
                <Bouton type="submit">Chercher</Bouton>
            </form>
            <TableauSimple :colonnes="colonnes" :lignes="visites.data" vide="Aucune visite.">
                <template #arrivee_le="{ ligne }">{{ dateHeure(ligne.arrivee_le) }}</template>
                <template #numero="{ ligne }"><Link class="font-medium text-primary-600 hover:underline" :href="route('admissions.show', ligne.id)">{{ ligne.numero }}</Link></template>
                <template #patient="{ ligne }">{{ ligne.patient?.nom_pat }} <span class="text-secondary-500">{{ ligne.patient?.num_dossier }}</span></template>
                <template #service="{ ligne }">{{ ligne.service?.nom }}</template>
                <template #medecin="{ ligne }">{{ ligne.medecin?.name }}</template>
            </TableauSimple>
            <Pagination :page="visites" />
        </Carte>
    </PageModule>
</template>
