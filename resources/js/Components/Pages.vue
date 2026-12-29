<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { computed } from 'vue';
import { ChevronLeft, ChevronRight } from 'lucide-vue-next';

/** Bas d'un tableau : lignes affichées, numéros de page et lignes par page. */
const props = defineProps({
    courante: { type: Number, required: true },
    derniere: { type: Number, required: true },
    de: Number,
    a: Number,
    total: { type: Number, required: true },
    par: { type: Number, required: true },
    choix: { type: Array, default: () => [10, 20, 30, 50, 100] },
});
defineEmits(['aller', 'par']);

// Première, dernière et voisines ; « … » entre deux morceaux.
const numeros = computed(() => {
    const garde = [...new Set([1, props.courante - 1, props.courante, props.courante + 1, props.derniere])].filter((n) => n >= 1 && n <= props.derniere).sort((x, y) => x - y);
    return garde.flatMap((n, i) => (i && n - garde[i - 1] > 1 ? [null, n] : [n]));
});
const tailles = computed(() => [...new Set([...props.choix, props.par])].sort((x, y) => x - y));
const bouton = 'inline-flex h-9 min-w-9 items-center justify-center rounded-lg border px-2 text-sm font-medium transition-colors disabled:cursor-not-allowed disabled:opacity-40';
const neutre = 'border-secondary-200 bg-white text-secondary-600 hover:bg-secondary-50 hover:text-secondary-900';
</script>

<template>
    <div v-if="total > choix[0]" class="flex flex-wrap items-center justify-between gap-3 text-sm text-secondary-500">
        <div class="flex flex-wrap items-center gap-3">
            <span><strong class="font-semibold text-secondary-700">{{ de || 0 }}</strong> à <strong class="font-semibold text-secondary-700">{{ a || 0 }}</strong> sur <strong class="font-semibold text-secondary-700">{{ total }}</strong></span>
            <label class="flex items-center gap-2">Lignes par page
                <select :value="par" class="rounded-lg border-secondary-200 bg-white py-1.5 pl-3 pr-8 text-sm text-secondary-700" @change="$emit('par', Number($event.target.value))"><option v-for="n in tailles" :key="n" :value="n">{{ n }}</option></select>
            </label>
        </div>
        <nav v-if="derniere > 1" class="flex items-center gap-1" aria-label="Pagination">
            <button type="button" :class="[bouton, neutre]" :disabled="courante === 1" aria-label="Page précédente" @click="$emit('aller', courante - 1)"><ChevronLeft class="h-4 w-4" /></button>
            <template v-for="(n, i) in numeros" :key="i">
                <span v-if="n === null" class="px-1">…</span>
                <button v-else type="button" :class="[bouton, n === courante ? 'border-primary-600 bg-primary-600 text-white' : neutre]" :aria-current="n === courante ? 'page' : undefined" :aria-label="`Page ${n}`" @click="$emit('aller', n)">{{ n }}</button>
            </template>
            <button type="button" :class="[bouton, neutre]" :disabled="courante === derniere" aria-label="Page suivante" @click="$emit('aller', courante + 1)"><ChevronRight class="h-4 w-4" /></button>
        </nav>
    </div>
</template>
