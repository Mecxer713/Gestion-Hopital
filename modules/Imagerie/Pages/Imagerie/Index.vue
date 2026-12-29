<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { Link } from '@inertiajs/vue3';
import Bouton from '@/Components/Bouton.vue';
import BoutonLigne from '@/Components/BoutonLigne.vue';
import Carte from '@/Components/Carte.vue';
import PageModule from '@/Components/PageModule.vue';
import TableauSimple from '@/Components/TableauSimple.vue';
import { date, teinte } from '@/format';

defineProps({ demandes: Object, outils: Object });
const colonnes = [{ key: 'num_demande', label: 'Demande' }, { key: 'created_at', label: 'Date' }, { key: 'patient', label: 'Patient' }, { key: 'examen', label: 'Examen' }, { key: 'images_count', label: 'Fichiers', droite: true }, { key: 'statut', label: 'Statut' }, { key: 'actions', label: '', droite: true }];
</script>

<template>
    <PageModule titre="Imagerie" sous-titre="Radiographies, échographies, scanners et leurs comptes rendus.">
        <template #actions><Bouton :href="route('imagerie.create')">Nouvelle demande</Bouton></template>
        <Carte>
            <TableauSimple :colonnes="colonnes" :page="demandes" :outils="outils" vide="Aucune demande.">
                <template #num_demande="{ ligne }"><Link class="font-medium text-primary-600 hover:underline" :href="route('imagerie.show', ligne.id)">{{ ligne.num_demande }}</Link><span v-if="ligne.urgent && ligne.statut !== 'Interprété'" class="ml-2 rounded-full bg-danger-100 px-2 py-0.5 text-xs font-semibold text-danger-700">Urgent</span></template>
                <template #created_at="{ ligne }">{{ date(ligne.created_at) }}</template>
                <template #patient="{ ligne }">{{ ligne.patient?.nom_pat }}</template>
                <template #examen="{ ligne }">{{ ligne.modalite }}, {{ ligne.region }}</template>
                <template #statut="{ ligne }"><span class="rounded-full px-2.5 py-0.5 text-xs font-medium" :class="teinte(ligne.statut)">{{ ligne.statut }}</span></template>
                <template #actions="{ ligne }"><BoutonLigne action="voir" :href="route('imagerie.show', ligne.id)" /></template>
            </TableauSimple>
        </Carte>
    </PageModule>
</template>
