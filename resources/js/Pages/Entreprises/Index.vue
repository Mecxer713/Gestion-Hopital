<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { Link, useForm } from '@inertiajs/vue3';
import Carte from '@/Components/Carte.vue';
import PageModule from '@/Components/PageModule.vue';
import TableauSimple from '@/Components/TableauSimple.vue';
import Formulaire from './Partials/Formulaire.vue';

defineProps({ entreprises: Array });
const form = useForm({ nom_entrep: '', telephone: '', email: '', adresse: '', taux_prise_en_charge: '', actif: true });
const colonnes = [
    { key: 'nom_entrep', label: 'Entreprise' }, { key: 'telephone', label: 'Téléphone' },
    { key: 'taux_prise_en_charge', label: 'Part prise en charge', droite: true }, { key: 'patients_count', label: 'Patients', droite: true }, { key: 'actif', label: 'Convention' },
];
</script>

<template>
    <PageModule titre="Entreprises conventionnées" sous-titre="Leur part est retirée de la facture du patient et réclamée par un relevé mensuel.">
        <Carte>
            <TableauSimple :colonnes="colonnes" :lignes="entreprises" vide="Aucune entreprise pour le moment.">
                <template #nom_entrep="{ ligne }"><Link class="font-medium text-primary-600 hover:underline" :href="route('entreprises.show', ligne.id)">{{ ligne.nom_entrep }}</Link></template>
                <template #taux_prise_en_charge="{ ligne }">{{ ligne.taux_prise_en_charge ? `${ligne.taux_prise_en_charge} %` : 'À renseigner' }}</template>
                <template #actif="{ ligne }">{{ ligne.actif ? 'Active' : 'Suspendue' }}</template>
            </TableauSimple>
        </Carte>
        <Carte titre="Ajouter une entreprise"><Formulaire :form="form" bouton="Ajouter" @envoyer="form.post(route('entreprises.store'))" /></Carte>
    </PageModule>
</template>
