<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { router } from '@inertiajs/vue3';
import { computed } from 'vue';
import Bouton from '@/Components/Bouton.vue';
import Carte from '@/Components/Carte.vue';
import Champ from '@/Components/Champ.vue';
import ChoixPeriode from '@/Components/ChoixPeriode.vue';
import Graphique from '@/Components/Graphique.vue';
import PageModule from '@/Components/PageModule.vue';
import TableauSimple from '@/Components/TableauSimple.vue';
import Chiffre from '@modules/Rapports/Components/Chiffre.vue';

const props = defineProps({ periode: Object, choix: Object, rapport: Object, autres: Array });
const parametres = computed(() => ({ periode: props.periode.choix, ...(props.periode.choix === 'libre' ? { du: props.periode.du, au: props.periode.au } : {}) }));
const ouvrir = (cle) => router.get(route('rapports.medicaux.show', { rapport: cle, ...parametres.value }));
</script>

<template>
    <PageModule :titre="rapport.titre" :sous-titre="`${periode.texte}. ${rapport.aide}`" :retour="route('rapports.medicaux.index', parametres)">
        <template #actions>
            <Champ v-if="autres.length > 1" id="rapport" type="select" label="Rapport" :options="autres" :model-value="rapport.cle" @update:model-value="ouvrir" />
            <ChoixPeriode :key="rapport.cle" :periode="periode" :choix="choix" :adresse="route('rapports.medicaux.show', rapport.cle)" />
            <Bouton class="mt-8 self-start" variante="neutre" externe :href="route('rapports.medicaux.excel', { rapport: rapport.cle, ...parametres })">Excel</Bouton>
            <Bouton class="mt-8 self-start" variante="neutre" externe :href="route('rapports.medicaux.pdf', { rapport: rapport.cle, ...parametres })">PDF</Bouton>
        </template>
        <div class="grid grid-cols-2 gap-3 lg:grid-cols-4"><Chiffre v-for="c in rapport.chiffres" :key="c.nom" :chiffre="c" /></div>
        <Carte v-if="rapport.etat.length" titre="Aujourd'hui">
            <dl class="flex flex-wrap gap-x-10 gap-y-3"><div v-for="c in rapport.etat" :key="c.nom"><dt class="text-sm text-secondary-500">{{ c.nom }}</dt><dd class="text-xl font-bold text-secondary-900">{{ Number(c.valeur).toLocaleString('fr-FR') }}</dd></div></dl>
        </Carte>
        <div class="grid gap-5 lg:grid-cols-2"><Graphique v-for="g in rapport.graphiques" :key="g.titre" :graphique="g" /></div>
        <Carte v-for="t in rapport.tableaux" :key="t.titre" :titre="t.titre"><TableauSimple :colonnes="t.colonnes" :lignes="t.lignes" :par-page="20" /></Carte>
    </PageModule>
</template>
