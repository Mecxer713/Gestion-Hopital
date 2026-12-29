<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { computed, onBeforeUnmount, reactive, ref, watch } from 'vue';
import { Download, Search, Upload, X } from 'lucide-vue-next';
import Bouton from '@/Components/Bouton.vue';
import ImportExcel from '@/Components/ImportExcel.vue';
import InputError from '@/Components/InputError.vue';
import { adresse, visiter } from '@/tableau';

/** Recherche, filtres, export et import d'une liste. « outils » vient de App\Support\Tableau. */
const props = defineProps({ outils: { type: Object, required: true } });

const lire = () => ({
    ...(props.outils.recherche ? { search: props.outils.recherche.valeur } : {}),
    ...Object.fromEntries(props.outils.choix.map((c) => [c.cle, c.valeur || 'tous'])),
    ...(props.outils.dates ? { du: props.outils.dates.du, au: props.outils.dates.au } : {}),
});
const filtre = reactive(lire());
const defaut = Object.fromEntries(props.outils.choix.map((c) => [c.cle, c.defaut || 'tous']));
const changements = () => Object.fromEntries(Object.entries(filtre).map(([cle, v]) => [cle, v === (defaut[cle] ?? '') ? '' : v]));
const actifs = computed(() => Object.values(changements()).some(Boolean));

let minuterie;
const appliquer = () => { clearTimeout(minuterie); visiter(changements()); };
const chercher = () => { clearTimeout(minuterie); minuterie = setTimeout(appliquer, 350); };
const effacer = () => { Object.assign(filtre, Object.fromEntries(Object.keys(filtre).map((cle) => [cle, defaut[cle] ?? '']))); appliquer(); };
onBeforeUnmount(() => clearTimeout(minuterie));
// Le retour arrière du navigateur change les filtres sans passer par ces champs ; une frappe en cours est gardée.
watch(() => props.outils, () => { const { search, ...reste } = lire(); Object.assign(filtre, reste); });

const importer = ref(false);
const champ = 'rounded-xl border-secondary-200 bg-white py-2 text-sm text-secondary-800 focus:border-primary-500 focus:ring-primary-500';
</script>

<template>
    <div class="w-full space-y-3">
        <div class="flex flex-wrap items-end gap-3">
            <form v-if="outils.recherche" class="relative min-w-[14rem] flex-1 sm:max-w-sm" role="search" @submit.prevent="appliquer">
                <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-secondary-400" />
                <input v-model="filtre.search" type="search" :placeholder="outils.recherche.aide" :aria-label="outils.recherche.aide" :class="['block w-full pl-9', champ]" @input="chercher">
            </form>
            <label v-for="c in outils.choix" :key="c.cle" class="text-xs font-medium text-secondary-500">{{ c.libelle }}
                <select v-model="filtre[c.cle]" :class="['mt-1 block max-w-[14rem] pl-3 pr-8', champ]" @change="appliquer">
                    <option value="tous">Tous</option>
                    <option v-for="o in c.options" :key="o.value" :value="o.value">{{ o.label }}</option>
                </select>
            </label>
            <template v-if="outils.dates">
                <label class="text-xs font-medium text-secondary-500">{{ outils.dates.libelle }}, du<input v-model="filtre.du" type="date" :max="filtre.au || undefined" :class="['mt-1 block px-3', champ]" @change="appliquer"></label>
                <label class="text-xs font-medium text-secondary-500">au<input v-model="filtre.au" type="date" :min="filtre.du || undefined" :class="['mt-1 block px-3', champ]" @change="appliquer"></label>
            </template>
            <button v-if="actifs" type="button" class="inline-flex items-center gap-1 py-2 text-sm font-medium text-secondary-500 hover:text-secondary-800" @click="effacer"><X class="h-4 w-4" />Effacer</button>
            <div v-if="outils.excel || outils.import" class="ml-auto flex gap-2">
                <Bouton v-if="outils.import" variante="neutre" @click="importer = true"><Upload class="h-4 w-4" />Importer</Bouton>
                <Bouton v-if="outils.excel" variante="neutre" externe :href="adresse({ ...changements(), excel: 1, page: '', par: '' })" title="Exporter la liste filtrée en Excel"><Download class="h-4 w-4" />Exporter</Bouton>
            </div>
        </div>
        <InputError :message="$page.props.errors?.excel" />
        <ImportExcel v-if="outils.import" :ouvert="importer" :envoi="outils.import.envoi" :modele="outils.import.modele" @fermer="importer = false" />
    </div>
</template>
