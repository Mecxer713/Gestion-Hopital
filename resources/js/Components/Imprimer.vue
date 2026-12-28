<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { computed } from 'vue';
import Bouton from '@/Components/Bouton.vue';

/** Bouton d'impression, visible seulement si le module Impression est actif. genre : etiquettes ou document. */
const props = defineProps({ type: { type: String, required: true }, id: { type: Number, required: true }, genre: { type: String, default: 'etiquettes' }, texte: { type: String, default: 'Étiquettes' } });
const nom = computed(() => `imprimer.${props.genre}`);
</script>

<template>
    <Bouton v-if="route().has(nom)" variante="neutre" externe target="_blank" :href="route(nom, [type, id])">{{ texte }}</Bouton>
</template>
