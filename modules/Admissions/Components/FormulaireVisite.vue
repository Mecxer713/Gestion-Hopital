<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import Champ from '@/Components/Champ.vue';

defineProps({ form: Object, types: Array, modes: Array, services: Array, medecins: Array });
const choix = (liste, vide) => [{ value: null, label: vide }, ...liste];
</script>

<template>
    <Champ id="type" v-model="form.type" type="select" label="Type de visite" :options="types" :error="form.errors.type" />
    <Champ id="service_id" v-model="form.service_id" type="select" label="Service" :options="choix(services, 'Non précisé')" :error="form.errors.service_id" />
    <Champ id="medecin_id" v-model="form.medecin_id" type="select" label="Médecin" :options="choix(medecins, 'Non précisé')" :error="form.errors.medecin_id" />
    <Champ id="motif" v-model="form.motif" class="sm:col-span-3" label="Motif" required :error="form.errors.motif" />
    <Champ id="mode_arrivee" v-model="form.mode_arrivee" type="select" label="Mode d'arrivée" :options="choix(modes, 'Non précisé')" :error="form.errors.mode_arrivee" />
    <Champ id="accompagnant" v-model="form.accompagnant" class="sm:col-span-2" label="Accompagné par" placeholder="Nom et téléphone" :error="form.errors.accompagnant" />
</template>
