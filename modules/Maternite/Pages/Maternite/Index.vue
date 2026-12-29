<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { peut } from '@/droits';
import { Link } from '@inertiajs/vue3';
import Bouton from '@/Components/Bouton.vue';
import BoutonLigne from '@/Components/BoutonLigne.vue';
import Carte from '@/Components/Carte.vue';
import PageModule from '@/Components/PageModule.vue';
import TableauSimple from '@/Components/TableauSimple.vue';
import { aujourdhui, date } from '@/format';

defineProps({ grossesses: Object, outils: Object });
const soignant = peut('MATERNITE:CREATE');
const enRetard = (jour) => jour && jour < aujourdhui();
</script>

<template>
    <PageModule titre="Maternité" sous-titre="Les grossesses suivies, par terme prévu.">
        <template #actions><Bouton v-if="soignant" :href="route('maternite.create')">Ouvrir un suivi</Bouton></template>
        <Carte>
            <TableauSimple :colonnes="[{ key: 'patient', label: 'Patiente' }, { key: 'terme_prevu', label: 'Terme prévu' }, { key: 'age', label: 'Âge de la grossesse' }, { key: 'visites', label: 'Visites', droite: true }, { key: 'prochaine_visite', label: 'Prochaine visite' }, { key: 'risques', label: 'Risques' }, { key: 'actions', label: '', droite: true }]" :page="grossesses" :outils="outils" vide="Aucune grossesse.">
                <template #patient="{ ligne }"><Link class="font-medium text-primary-600 hover:underline" :href="route('maternite.show', ligne.id)">{{ ligne.patient?.nom_pat }}</Link></template>
                <template #terme_prevu="{ ligne }">{{ date(ligne.terme_prevu) }}</template>
                <template #age="{ ligne }">{{ ligne.statut === 'En cours' ? ligne.age : '' }}</template>
                <template #prochaine_visite="{ ligne }"><span v-if="ligne.statut === 'En cours'" :class="{ 'font-semibold text-danger-700': enRetard(ligne.prochaine_visite) }">{{ date(ligne.prochaine_visite) }}<span v-if="enRetard(ligne.prochaine_visite)"> · manquée</span></span></template>
                <template #actions="{ ligne }"><BoutonLigne action="voir" :href="route('maternite.show', ligne.id)" /></template>
            </TableauSimple>
        </Carte>
    </PageModule>
</template>
