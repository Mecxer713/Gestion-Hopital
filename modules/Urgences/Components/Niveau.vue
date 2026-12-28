<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
/** Étiquette du niveau de gravité : la couleur ne remplace jamais le texte. */
defineProps({ niveau: Number, niveaux: Object });
const teintes = { 1: 'bg-danger-600 text-white', 2: 'bg-orange-500 text-white', 3: 'bg-amber-200 text-amber-900', 4: 'bg-emerald-100 text-emerald-800', 5: 'bg-sky-100 text-sky-800' };
</script>

<template>
    <span class="whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-semibold" :class="teintes[niveau] || 'bg-secondary-200 text-secondary-800'">{{ niveau ? `${niveau} · ${niveaux[niveau]?.nom ?? ''}` : 'À trier' }}</span>
</template>
