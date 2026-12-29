<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { Link } from '@inertiajs/vue3';
import BoutonLigne from '@/Components/BoutonLigne.vue';
import Carte from '@/Components/Carte.vue';
import PageModule from '@/Components/PageModule.vue';
import TableauSimple from '@/Components/TableauSimple.vue';
import { dateHeure, teinte } from '@/format';

defineProps({ sens: String, transferts: Object, outils: Object });
const onglets = { recus: 'Reçus', envoyes: 'Envoyés' };
</script>

<template>
    <PageModule titre="Transferts entre hôpitaux" sous-titre="Pour en envoyer un, ouvrez le dossier du patient, rubrique Transferts.">
        <nav class="flex gap-2" aria-label="Sens"><Link v-for="(nom, cle) in onglets" :key="cle" :href="route('transferts.index', { sens: cle })" class="rounded-xl px-4 py-2 text-sm font-semibold" :class="cle === sens ? 'bg-primary-600 text-white' : 'bg-white text-secondary-700 ring-1 ring-secondary-200'" :aria-current="cle === sens ? 'page' : undefined">{{ nom }}</Link></nav>
        <Carte>
            <TableauSimple :colonnes="[{ key: 'date', label: 'Date' }, { key: 'patient', label: 'Patient' }, { key: 'hopital', label: sens === 'recus' ? 'Envoyé par' : 'Destination' }, { key: 'service', label: 'Service' }, { key: 'medecin', label: 'Médecin' }, { key: 'statut', label: 'Statut' }, { key: 'actions', label: '', droite: true }]" :page="transferts" :outils="outils" vide="Aucun transfert.">
                <template #date="{ ligne }">{{ dateHeure(ligne.date) }}</template>
                <template #patient="{ ligne }"><Link class="font-medium text-primary-600 hover:underline" :href="route('transferts.show', ligne.id)">{{ ligne.patient }}</Link><span v-if="ligne.urgent" class="ml-2 rounded-full bg-danger-100 px-2 py-0.5 text-xs font-semibold text-danger-700">Urgent</span></template>
                <template #statut="{ ligne }"><span class="rounded-full px-2.5 py-0.5 text-xs font-medium" :class="teinte(ligne.statut)">{{ ligne.statut }}</span></template>
                <template #actions="{ ligne }"><BoutonLigne action="voir" :href="route('transferts.show', ligne.id)" /></template>
            </TableauSimple>
        </Carte>
    </PageModule>
</template>
