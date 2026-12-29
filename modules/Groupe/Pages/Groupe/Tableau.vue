<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { router } from '@inertiajs/vue3';
import { computed } from 'vue';
import { Download } from 'lucide-vue-next';
import Bouton from '@/Components/Bouton.vue';
import Carte from '@/Components/Carte.vue';
import Champ from '@/Components/Champ.vue';
import Graphique from '@/Components/Graphique.vue';
import PageModule from '@/Components/PageModule.vue';
import TableauSimple from '@/Components/TableauSimple.vue';
import { montant } from '@/format';

const props = defineProps({ groupe: Object, mois: String, tableau: Object });
const nombre = (n) => Number(n || 0).toLocaleString('fr-FR');
const argent = (sommes) => Object.entries(sommes).map(([devise, total]) => montant(total, devise));
const activites = computed(() => Object.keys(props.tableau.total));
const lignesActivite = computed(() => activites.value.map((nom) => ({ id: nom, nom, total: props.tableau.total[nom], ...Object.fromEntries(props.tableau.hopitaux.map((h) => [`h${h.id}`, h.activite[nom] ?? 0])) })));
const colonnesActivite = computed(() => [{ key: 'nom', label: 'Activité' }, ...props.tableau.hopitaux.map((h) => ({ key: `h${h.id}`, label: h.nom, droite: true })), { key: 'total', label: 'Groupe', droite: true }]);
const parHopital = (titre, valeur, unite = '', aide = '') => ({ type: 'classement', titre, unite, aide, etiquettes: props.tableau.hopitaux.map((h) => h.nom), series: [{ nom: titre, valeurs: props.tableau.hopitaux.map(valeur) }] });
const graphiques = computed(() => [
    ...Object.keys(props.tableau.recettes.facture).map((d) => parHopital(`Facturé (${d})`, (h) => h.recettes.facture[d] ?? 0, d)),
    parHopital('Lits occupés', (h) => h.occupation, '%'),
    ...['Consultations', 'Admissions'].filter((nom) => activites.value.includes(nom)).map((nom) => parHopital(nom, (h) => h.activite[nom] ?? 0)),
]);
</script>

<template>
    <PageModule :titre="groupe.nom" sous-titre="Totaux du mois pour chaque hôpital, sans aucune donnée de patient.">
        <template #actions><Bouton v-if="tableau.hopitaux.length" class="self-end" variante="neutre" externe :href="route(route().current(), { ...route().params, mois, excel: 1 })"><Download class="h-4 w-4" />Exporter</Bouton><Champ id="mois" type="month" label="Mois" :model-value="mois" @update:model-value="$event && router.get(route().current(), { ...route().params, mois: $event }, { preserveState: true })" /></template>
        <p v-if="!tableau.hopitaux.length" class="rounded-2xl bg-white p-6 text-sm text-secondary-600 ring-1 ring-secondary-200">Aucun hôpital dans ce groupe.</p>
        <template v-else>
            <div class="grid gap-6 sm:grid-cols-2">
                <Carte v-for="(titre, cle) in { facture: 'Facturé', encaisse: 'Encaissé' }" :key="cle" :titre="titre"><p v-for="m in argent(tableau.recettes[cle])" :key="m" class="text-2xl font-bold tabular-nums text-secondary-900">{{ m }}</p><p v-if="!argent(tableau.recettes[cle]).length" class="text-sm text-secondary-500">Rien ce mois-ci.</p></Carte>
            </div>
            <div class="grid gap-5 lg:grid-cols-2"><Graphique v-for="g in graphiques" :key="g.titre" :graphique="g" /></div>
            <Carte titre="Recettes et lits">
                <TableauSimple :colonnes="[{ key: 'nom', label: 'Hôpital' }, { key: 'facture', label: 'Facturé', droite: true }, { key: 'encaisse', label: 'Encaissé', droite: true }, { key: 'occupation', label: 'Lits occupés', droite: true }]" :lignes="tableau.hopitaux">
                    <template v-for="cle in ['facture', 'encaisse']" :key="cle" #[cle]="{ ligne }"><span v-for="m in argent(ligne.recettes[cle])" :key="m" class="block">{{ m }}</span></template>
                    <template #occupation="{ ligne }">{{ ligne.occupation === null ? 'Non connu' : `${ligne.occupation} %` }}</template>
                </TableauSimple>
            </Carte>
            <Carte titre="Activité">
                <TableauSimple :colonnes="colonnesActivite" :lignes="lignesActivite"><template v-for="c in colonnesActivite.slice(1)" :key="c.key" #[c.key]="{ ligne }"><span :class="{ 'font-semibold': c.key === 'total' }">{{ nombre(ligne[c.key]) }}</span></template></TableauSimple>
            </Carte>
        </template>
    </PageModule>
</template>
