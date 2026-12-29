<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { router } from '@inertiajs/vue3';
import { peut } from '@/droits';
import Bouton from '@/Components/Bouton.vue';
import BoutonLigne from '@/Components/BoutonLigne.vue';
import Carte from '@/Components/Carte.vue';
import Imprimer from '@/Components/Imprimer.vue';
import PageModule from '@/Components/PageModule.vue';
import TableauSimple from '@/Components/TableauSimple.vue';
import { date, dateHeure, teinte } from '@/format';

defineProps({ ordonnances: Object, delivrances: Array, outils: Object });
const annuler = (d) => {
    if (confirm(`Annuler la délivrance de ${d.ordonnance} ? Les médicaments retournent en stock et la facture est annulée.`)) {
        router.patch(route('delivrances.annuler', d.id), {}, { preserveScroll: true });
    }
};
</script>

<template>
    <PageModule titre="Délivrance des médicaments" sous-titre="Chaque sortie diminue le stock et prépare la facture pour la caisse.">
        <Carte titre="Ordonnances à délivrer">
            <TableauSimple :colonnes="[{ key: 'datedes', label: 'Date' }, { key: 'num_ordonnance', label: 'Ordonnance' }, { key: 'nom_malade', label: 'Patient' }, { key: 'medicaments', label: 'Médicaments' }, { key: 'actions', label: '', droite: true }]" :page="ordonnances" :outils="outils" vide="Aucune ordonnance en attente.">
                <template #datedes="{ ligne }">{{ date(ligne.datedes) }}</template>
                <template #medicaments="{ ligne }"><span class="whitespace-pre-line">{{ ligne.medicaments }}</span></template>
                <template #actions="{ ligne }"><BoutonLigne action="delivrer" :href="route('delivrances.create', ligne.id)" /></template>
            </TableauSimple>
        </Carte>
        <Carte titre="Dernières délivrances">
            <template #actions><Bouton variante="neutre" :href="route('delivrances.historique')">Toutes les délivrances</Bouton></template>
            <TableauSimple :colonnes="[{ key: 'date', label: 'Date' }, { key: 'ordonnance', label: 'Ordonnance' }, { key: 'patient', label: 'Patient' }, { key: 'agent', label: 'Agent' }, { key: 'facture', label: 'Facture' }, { key: 'statut', label: 'Statut' }, { key: 'actions', label: '', droite: true }]" :lignes="delivrances">
                <template #date="{ ligne }">{{ dateHeure(ligne.date) }}</template>
                <template #statut="{ ligne }"><span v-if="ligne.statut" class="rounded-full px-2.5 py-0.5 text-xs font-medium" :class="teinte(ligne.statut)">{{ ligne.statut }}</span></template>
                <template #actions="{ ligne }"><Imprimer type="medicament" :id="ligne.id" /><BoutonLigne v-if="ligne.annulable && peut('DELIVRANCES:DELETE')" action="annuler" @click="annuler(ligne)" /></template>
            </TableauSimple>
        </Carte>
    </PageModule>
</template>
