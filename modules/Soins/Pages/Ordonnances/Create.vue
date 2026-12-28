<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { useForm } from '@inertiajs/vue3';
import PageModule from '@/Components/PageModule.vue';
import { aujourdhui } from '@/format';
import Formulaire from './Partials/Formulaire.vue';

const props = defineProps({ produits: Array, patient: Object, medecin: String });
const form = useForm({ patient_id: props.patient?.id ?? null, nom_medecin: props.medecin, datedes: aujourdhui(), poids: '', allergie_confirmee: false, valider: false, lignes: [] });
</script>

<template>
    <PageModule titre="Nouvelle ordonnance" sous-titre="Le numéro est attribué automatiquement." :retour="route('ordonnances.index')" largeur="max-w-5xl">
        <Formulaire v-bind="{ form, produits, patient }" @envoyer="form.post(route('ordonnances.store'), { preserveScroll: true })" />
    </PageModule>
</template>
