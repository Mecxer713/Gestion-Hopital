<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { Link, router, usePage } from '@inertiajs/vue3';
import { reactive } from 'vue';
import Bouton from '@/Components/Bouton.vue';
import Carte from '@/Components/Carte.vue';
import Champ from '@/Components/Champ.vue';
import PageModule from '@/Components/PageModule.vue';
import Pagination from '@/Components/Pagination.vue';
import TableauSimple from '@/Components/TableauSimple.vue';
import { aujourdhui, date } from '@/format';

const props = defineProps({ grossesses: Object, filters: Object });
const soignant = usePage().props.auth.user.roles.some((r) => ['Médecin', 'Infirmier'].includes(r));
const filtre = reactive({ search: props.filters.search || '', statut: props.filters.statut || 'En cours' });
const filtrer = () => router.get(route('maternite.index'), Object.fromEntries(Object.entries(filtre).filter(([, v]) => v)), { preserveState: true });
const enRetard = (jour) => jour && jour < aujourdhui();
</script>

<template>
    <PageModule titre="Maternité" sous-titre="Les grossesses suivies, par terme prévu.">
        <template #actions><Bouton v-if="soignant" :href="route('maternite.create')">Ouvrir un suivi</Bouton></template>
        <Carte>
            <form class="mb-5 grid items-end gap-4 sm:grid-cols-4" @submit.prevent="filtrer">
                <Champ id="search" v-model="filtre.search" class="sm:col-span-2" label="Patiente ou numéro de dossier" />
                <Champ id="statut" v-model="filtre.statut" type="select" label="Statut" :options="['En cours', 'Accouchée', 'Interrompue']" />
                <Bouton type="submit">Chercher</Bouton>
            </form>
            <TableauSimple :colonnes="[{ key: 'patient', label: 'Patiente' }, { key: 'terme_prevu', label: 'Terme prévu' }, { key: 'age', label: 'Âge de la grossesse' }, { key: 'visites', label: 'Visites', droite: true }, { key: 'prochaine_visite', label: 'Prochaine visite' }, { key: 'risques', label: 'Risques' }]" :lignes="grossesses.data" vide="Aucune grossesse.">
                <template #patient="{ ligne }"><Link class="font-medium text-primary-600 hover:underline" :href="route('maternite.show', ligne.id)">{{ ligne.patient?.nom_pat }}</Link></template>
                <template #terme_prevu="{ ligne }">{{ date(ligne.terme_prevu) }}</template>
                <template #age="{ ligne }">{{ ligne.statut === 'En cours' ? ligne.age : '' }}</template>
                <template #prochaine_visite="{ ligne }"><span v-if="ligne.statut === 'En cours'" :class="{ 'font-semibold text-danger-700': enRetard(ligne.prochaine_visite) }">{{ date(ligne.prochaine_visite) }}<span v-if="enRetard(ligne.prochaine_visite)"> · manquée</span></span></template>
            </TableauSimple>
            <Pagination :page="grossesses" />
        </Carte>
    </PageModule>
</template>
