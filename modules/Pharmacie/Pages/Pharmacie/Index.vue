<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { Link, router } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import Carte from '@/Components/Carte.vue';
import Imprimer from '@/Components/Imprimer.vue';
import PageModule from '@/Components/PageModule.vue';
import Pagination from '@/Components/Pagination.vue';
import TableauSimple from '@/Components/TableauSimple.vue';
import { date, dateHeure, teinte } from '@/format';

const props = defineProps({ ordonnances: Object, delivrances: Array, filters: Object });
const terme = ref(props.filters.search || '');
let minuterie;
watch(terme, (search) => {
    clearTimeout(minuterie);
    minuterie = setTimeout(() => router.get(route('delivrances.index'), { search: search || undefined }, { preserveState: true, preserveScroll: true, replace: true }), 300);
});
const annuler = (d) => {
    if (confirm(`Annuler la délivrance de ${d.ordonnance} ? Les médicaments retournent en stock et la facture est annulée.`)) {
        router.patch(route('delivrances.annuler', d.id), {}, { preserveScroll: true });
    }
};
</script>

<template>
    <PageModule titre="Délivrance des médicaments" sous-titre="Chaque sortie diminue le stock et prépare la facture pour la caisse.">
        <Carte titre="Ordonnances à délivrer">
            <template #actions><input v-model="terme" type="search" aria-label="Rechercher" placeholder="Patient ou numéro" class="rounded-xl border border-secondary-300 bg-white px-4 py-2 text-sm"></template>
            <TableauSimple :colonnes="[{ key: 'datedes', label: 'Date' }, { key: 'num_ordonnance', label: 'Ordonnance' }, { key: 'nom_malade', label: 'Patient' }, { key: 'medicaments', label: 'Médicaments' }, { key: 'actions', label: '', droite: true }]" :lignes="ordonnances.data" vide="Aucune ordonnance en attente.">
                <template #datedes="{ ligne }">{{ date(ligne.datedes) }}</template>
                <template #medicaments="{ ligne }"><span class="whitespace-pre-line">{{ ligne.medicaments }}</span></template>
                <template #actions="{ ligne }"><Link v-peut="'delivrances.create'" class="font-medium text-primary-600 hover:underline" :href="route('delivrances.create', ligne.id)">Délivrer</Link></template>
            </TableauSimple>
            <Pagination :page="ordonnances" />
        </Carte>
        <Carte titre="Dernières délivrances">
            <TableauSimple :colonnes="[{ key: 'date', label: 'Date' }, { key: 'ordonnance', label: 'Ordonnance' }, { key: 'patient', label: 'Patient' }, { key: 'agent', label: 'Agent' }, { key: 'facture', label: 'Facture' }, { key: 'statut', label: 'Statut' }, { key: 'actions', label: '', droite: true }]" :lignes="delivrances">
                <template #date="{ ligne }">{{ dateHeure(ligne.date) }}</template>
                <template #statut="{ ligne }"><span v-if="ligne.statut" class="rounded-full px-2.5 py-0.5 text-xs font-medium" :class="teinte(ligne.statut)">{{ ligne.statut }}</span></template>
                <template #actions="{ ligne }"><Imprimer class="mr-3" type="medicament" :id="ligne.id" /><button v-if="ligne.annulable" type="button" class="text-danger-600 hover:underline" @click="annuler(ligne)">Annuler</button></template>
            </TableauSimple>
        </Carte>
    </PageModule>
</template>
