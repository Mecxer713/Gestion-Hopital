<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
/** Tableau sans pagination. Chaque colonne : { key, label, droite? }. */
defineProps({
    colonnes: { type: Array, required: true },
    lignes: { type: Array, required: true },
    vide: { type: String, default: 'Aucune donnée.' },
});
</script>

<template>
    <div class="overflow-x-auto">
        <table class="min-w-full text-sm">
            <thead>
                <tr class="border-b border-secondary-200 text-xs uppercase tracking-wider text-secondary-500">
                    <th v-for="c in colonnes" :key="c.key" class="px-3 py-2 font-semibold" :class="c.droite ? 'text-right' : 'text-left'">{{ c.label }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-secondary-100">
                <tr v-if="!lignes.length"><td :colspan="colonnes.length" class="px-3 py-6 text-center text-secondary-500">{{ vide }}</td></tr>
                <tr v-for="(ligne, i) in lignes" :key="ligne.id ?? i">
                    <td v-for="c in colonnes" :key="c.key" class="px-3 py-2.5 text-secondary-800" :class="{ 'text-right tabular-nums': c.droite }">
                        <slot :name="c.key" :ligne="ligne" :index="i">{{ ligne[c.key] ?? '' }}</slot>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>
