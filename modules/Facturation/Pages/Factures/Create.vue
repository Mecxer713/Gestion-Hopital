<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { useForm } from '@inertiajs/vue3';
import PageModule from '@/Components/PageModule.vue';
import { aujourdhui } from '@/format';
import Formulaire from './Partials/Formulaire.vue';

const props = defineProps({ devises: Array, tarifs: Array, categories: Array, patient: Object });
const form = useForm({
    date_facture: aujourdhui(),
    patient_id: props.patient?.id ?? null,
    nom_patient: '',
    devise: props.devises[0],
    convention: true,
    lignes: [],
});
</script>

<template>
    <PageModule titre="Nouvelle facture" sous-titre="Le numéro est attribué automatiquement." :retour="route('factures.index')" largeur="max-w-6xl">
        <Formulaire v-bind="{ form, devises, tarifs, categories, patient }" :annuler="route('factures.index')" @envoyer="form.post(route('factures.store'))" />
    </PageModule>
</template>
