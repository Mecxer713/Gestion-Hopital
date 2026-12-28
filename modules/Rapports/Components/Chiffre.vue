<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { computed } from 'vue';

/** Un chiffre clé, avec son écart à la période précédente. */
const props = defineProps({ chiffre: { type: Object, required: true }, compact: Boolean });
const ecrire = (v) => Number(v).toLocaleString('fr-FR', { maximumFractionDigits: 1 });
const ecart = computed(() => {
    const { valeur, avant, unite } = props.chiffre;
    if (valeur === null || avant === null || avant === undefined) return null;
    const difference = valeur - avant;
    if (!difference) return 'Stable';
    const signe = difference > 0 ? '+' : '−';
    if (unite === '%') return `${signe}${ecrire(Math.abs(difference))} pt`;
    return avant ? `${signe}${ecrire(Math.round(Math.abs(difference * 100) / avant))} %` : null;
});
</script>

<template>
    <div v-if="compact" class="flex items-baseline justify-between gap-3 py-1.5 text-sm">
        <dt class="text-secondary-600">{{ chiffre.nom }}</dt>
        <dd class="whitespace-nowrap font-semibold tabular-nums text-secondary-900">{{ chiffre.valeur === null ? '–' : `${ecrire(chiffre.valeur)} ${chiffre.unite}` }}</dd>
    </div>
    <div v-else class="rounded-2xl border border-secondary-200 bg-white p-4">
        <p class="text-sm text-secondary-500">{{ chiffre.nom }}</p>
        <p class="mt-1 text-2xl font-bold text-secondary-900">
            <template v-if="chiffre.valeur === null"><span class="text-base font-medium text-secondary-500">Non calculé</span></template>
            <template v-else>{{ ecrire(chiffre.valeur) }} <span class="text-base font-semibold text-secondary-500">{{ chiffre.unite }}</span></template>
        </p>
        <p v-if="ecart" class="mt-1 text-xs text-secondary-500" :title="`Période précédente : ${ecrire(chiffre.avant)} ${chiffre.unite}`"><span class="font-semibold text-secondary-700">{{ ecart }}</span> par rapport à la période précédente</p>
    </div>
</template>
