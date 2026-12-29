<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { router } from '@inertiajs/vue3';
import BoutonLigne from '@/Components/BoutonLigne.vue';
import Carte from '@/Components/Carte.vue';
import Imprimer from '@/Components/Imprimer.vue';
import PageModule from '@/Components/PageModule.vue';
import TableauSimple from '@/Components/TableauSimple.vue';
import { peut } from '@/droits';
import { dateHeure, teinte } from '@/format';

defineProps({ delivrances: Object, outils: Object });
const colonnes = [{ key: 'date', label: 'Date' }, { key: 'ordonnance', label: 'Ordonnance' }, { key: 'patient', label: 'Patient' }, { key: 'agent', label: 'Agent' }, { key: 'facture', label: 'Facture' }, { key: 'statut', label: 'Statut' }, { key: 'actions', label: '', droite: true }];
const annuler = (d) => {
    if (confirm(`Annuler la délivrance de ${d.ordonnance} ? Les médicaments retournent en stock et la facture est annulée.`)) router.patch(route('delivrances.annuler', d.id), {}, { preserveScroll: true });
};
</script>

<template>
    <PageModule titre="Délivrances faites" sous-titre="Tous les médicaments remis, avec leur facture." :retour="route('delivrances.index')">
        <Carte>
            <TableauSimple :colonnes="colonnes" :page="delivrances" :outils="outils" vide="Aucune délivrance.">
                <template #date="{ ligne }">{{ dateHeure(ligne.date) }}</template>
                <template #statut="{ ligne }"><span v-if="ligne.statut" class="rounded-full px-2.5 py-0.5 text-xs font-medium" :class="teinte(ligne.statut)">{{ ligne.statut }}</span></template>
                <template #actions="{ ligne }"><Imprimer type="medicament" :id="ligne.id" /><BoutonLigne v-if="ligne.annulable && peut('DELIVRANCES:DELETE')" action="annuler" @click="annuler(ligne)" /></template>
            </TableauSimple>
        </Carte>
    </PageModule>
</template>
