<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import Bouton from '@/Components/Bouton.vue';
import Champ from '@/Components/Champ.vue';

defineProps({ form: Object, bouton: String, types: Array });
defineEmits(['envoyer']);
</script>

<template>
    <form class="grid items-start gap-4 sm:grid-cols-3" @submit.prevent="$emit('envoyer')">
        <Champ id="nom_entrep" v-model="form.nom_entrep" label="Nom" required :error="form.errors.nom_entrep" />
        <Champ id="type" v-model="form.type" type="select" label="Type de payeur" :options="types" :error="form.errors.type" />
        <Champ id="taux" v-model="form.taux_prise_en_charge" type="number" min="0" max="100" step="0.01" label="Part prise en charge (%)" required :error="form.errors.taux_prise_en_charge" />
        <Champ id="telephone" v-model="form.telephone" type="tel" label="Téléphone" :error="form.errors.telephone" />
        <Champ id="email" v-model="form.email" type="email" label="E-mail" :error="form.errors.email" />
        <Champ id="adresse" v-model="form.adresse" label="Adresse" :error="form.errors.adresse" />
        <Champ id="actif" v-model="form.actif" type="select" label="Convention" :options="[{ value: true, label: 'Active' }, { value: false, label: 'Suspendue' }]" />
        <div class="flex items-end justify-end sm:col-span-2 sm:pt-8"><Bouton type="submit" :disabled="form.processing">{{ bouton }}</Bouton></div>
    </form>
</template>
