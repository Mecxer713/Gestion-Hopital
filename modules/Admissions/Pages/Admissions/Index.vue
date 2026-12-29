<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { Link } from '@inertiajs/vue3';
import Bouton from '@/Components/Bouton.vue';
import BoutonLigne from '@/Components/BoutonLigne.vue';
import Carte from '@/Components/Carte.vue';
import PageModule from '@/Components/PageModule.vue';
import TableauSimple from '@/Components/TableauSimple.vue';
import { dateHeure } from '@/format';

defineProps({ visites: Object, services: Array, outils: Object });
const colonnes = [{ key: 'arrivee_le', label: 'Arrivée' }, { key: 'numero', label: 'Visite' }, { key: 'patient', label: 'Patient' }, { key: 'type', label: 'Type' }, { key: 'service', label: 'Service' }, { key: 'medecin', label: 'Médecin' }, { key: 'motif', label: 'Motif' }, { key: 'statut', label: 'Statut' }, { key: 'actions', label: '', droite: true }];
</script>

<template>
    <PageModule titre="Admissions" sous-titre="Les patients présents, de l'accueil à la sortie.">
        <template #actions><Bouton :href="route('admissions.create')">Admettre un patient</Bouton></template>
        <Carte>
            <TableauSimple :colonnes="colonnes" :page="visites" :outils="outils" vide="Aucune visite.">
                <template #arrivee_le="{ ligne }">{{ dateHeure(ligne.arrivee_le) }}</template>
                <template #numero="{ ligne }"><Link class="font-medium text-primary-600 hover:underline" :href="route('admissions.show', ligne.id)">{{ ligne.numero }}</Link></template>
                <template #patient="{ ligne }">{{ ligne.patient?.nom_pat }} <span class="text-secondary-500">{{ ligne.patient?.num_dossier }}</span></template>
                <template #service="{ ligne }">{{ ligne.service?.nom }}</template>
                <template #medecin="{ ligne }">{{ ligne.medecin?.name }}</template>
                <template #actions="{ ligne }"><BoutonLigne action="voir" :href="route('admissions.show', ligne.id)" /></template>
            </TableauSimple>
        </Carte>
    </PageModule>
</template>
