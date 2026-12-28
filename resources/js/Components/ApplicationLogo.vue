<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
// Déclinaisons dans public/images/marque : logo, logo-inverse, logo-monochrome, symbole, wordmark, wordmark-inverse.
defineProps({ variante: { type: String, default: 'logo' } });
</script>

<template>
    <img :src="`/images/marque/${variante}.svg`" alt="FAVORIX HEALTH">
</template>
