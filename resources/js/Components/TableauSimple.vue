<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { computed, ref, watch } from 'vue';
import { Search } from 'lucide-vue-next';
import BarreTable from '@/Components/BarreTable.vue';
import Pages from '@/Components/Pages.vue';
import Pagination from '@/Components/Pagination.vue';

/**
 * Tableau. Chaque colonne : { key, label, droite? }. Avec « page » (liste paginée par le serveur) et
 * « outils », la recherche et les pages viennent du serveur. Avec « lignes », tout se fait ici.
 */
const props = defineProps({
    colonnes: { type: Array, required: true },
    lignes: { type: Array, default: () => [] },
    page: Object,
    outils: Object,
    vide: { type: String, default: 'Aucune donnée.' },
    parPage: { type: Number, default: 10 },
});

const terme = ref('');
const courante = ref(1);
const par = ref(props.parPage);
const simple = (t) => String(t).normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
/** Tout le texte d'une ligne, objets liés compris. */
const texte = (v) => (v === null || v === undefined || typeof v === 'boolean' ? '' : typeof v === 'object' ? Object.values(v).map(texte).join(' ') : String(v));
const trouvees = computed(() => {
    const cherche = simple(terme.value.trim());
    return cherche ? props.lignes.filter((l) => simple(texte(l)).includes(cherche)) : props.lignes;
});
const derniere = computed(() => Math.max(1, Math.ceil(trouvees.value.length / par.value)));
const debut = computed(() => (Math.min(courante.value, derniere.value) - 1) * par.value);
const visibles = computed(() => (props.page ? props.page.data : trouvees.value.slice(debut.value, debut.value + par.value)));
watch([terme, par], () => { courante.value = 1; });
</script>

<template>
    <div class="space-y-4">
        <BarreTable v-if="outils" :outils="outils" />
        <div v-else-if="!page && lignes.length > parPage" class="relative max-w-sm">
            <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-secondary-400" />
            <input v-model="terme" type="search" placeholder="Filtrer ce tableau" aria-label="Filtrer ce tableau" class="block w-full rounded-xl border-secondary-200 bg-white py-2 pl-9 text-sm text-secondary-800 focus:border-primary-500 focus:ring-primary-500">
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="border-b border-secondary-200 text-xs uppercase tracking-wider text-secondary-500">
                        <th v-for="c in colonnes" :key="c.key" class="px-3 py-2 font-semibold" :class="c.droite ? 'text-right' : 'text-left'">{{ c.label || (c.key === 'actions' ? 'Actions' : '') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-secondary-100">
                    <tr v-if="!visibles.length"><td :colspan="colonnes.length" class="px-3 py-6 text-center text-secondary-500">{{ terme ? 'Rien ne correspond à cette recherche.' : vide }}</td></tr>
                    <tr v-for="(ligne, i) in visibles" :key="ligne.id ?? debut + i" class="hover:bg-secondary-50/60">
                        <td v-for="c in colonnes" :key="c.key" class="px-3 py-2.5 text-secondary-800" :class="{ 'text-right tabular-nums': c.droite }">
                            <div v-if="c.key === 'actions'" class="flex items-center justify-end gap-2"><slot name="actions" :ligne="ligne" :index="page ? i : debut + i" /></div>
                            <slot v-else :name="c.key" :ligne="ligne" :index="page ? i : debut + i">{{ ligne[c.key] ?? '' }}</slot>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <Pagination v-if="page" :page="page" />
        <Pages v-else :courante="Math.min(courante, derniere)" :derniere="derniere" :de="trouvees.length ? debut + 1 : 0" :a="Math.min(debut + par, trouvees.length)" :total="trouvees.length" :par="par" :choix="[parPage, 20, 50, 100].filter((n, i) => !i || n > parPage)" @aller="(n) => (courante = n)" @par="(n) => (par = n)" />
    </div>
</template>
