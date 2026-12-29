<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { Link, useForm } from '@inertiajs/vue3';
import BoutonLigne from '@/Components/BoutonLigne.vue';
import Carte from '@/Components/Carte.vue';
import PageModule from '@/Components/PageModule.vue';
import TableauSimple from '@/Components/TableauSimple.vue';
import Formulaire from './Partials/Formulaire.vue';

defineProps({ entreprises: Object, types: Array, outils: Object });
const form = useForm({ nom_entrep: '', type: 'Entreprise', telephone: '', email: '', adresse: '', taux_prise_en_charge: '', actif: true });
const colonnes = [
    { key: 'nom_entrep', label: 'Payeur' }, { key: 'type', label: 'Type' }, { key: 'telephone', label: 'Téléphone' },
    { key: 'taux_prise_en_charge', label: 'Part prise en charge', droite: true }, { key: 'patients_count', label: 'Patients', droite: true }, { key: 'actif', label: 'Convention' }, { key: 'actions', label: '', droite: true },
];
</script>

<template>
    <PageModule titre="Payeurs" sous-titre="Entreprises, assurances, mutuelles et caisses publiques. Leur part est retirée de la facture du patient et réclamée par un relevé mensuel.">
        <Carte>
            <TableauSimple :colonnes="colonnes" :page="entreprises" :outils="outils" vide="Aucun payeur pour le moment.">
                <template #nom_entrep="{ ligne }"><Link class="font-medium text-primary-600 hover:underline" :href="route('entreprises.show', ligne.id)">{{ ligne.nom_entrep }}</Link></template>
                <template #taux_prise_en_charge="{ ligne }">{{ ligne.taux_prise_en_charge ? `${ligne.taux_prise_en_charge} %` : 'À renseigner' }}</template>
                <template #actif="{ ligne }">{{ ligne.actif ? 'Active' : 'Suspendue' }}</template>
                <template #actions="{ ligne }"><BoutonLigne action="voir" :href="route('entreprises.show', ligne.id)" /></template>
            </TableauSimple>
        </Carte>
        <Carte titre="Ajouter un payeur"><Formulaire :form="form" :types="types" bouton="Ajouter" @envoyer="form.post(route('entreprises.store'))" /></Carte>
    </PageModule>
</template>
