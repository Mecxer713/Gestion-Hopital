<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { router } from '@inertiajs/vue3';
import { computed } from 'vue';
import Bouton from '@/Components/Bouton.vue';
import Carte from '@/Components/Carte.vue';
import Champ from '@/Components/Champ.vue';
import Graphique from '@/Components/Graphique.vue';
import PageModule from '@/Components/PageModule.vue';

const props = defineProps({ mois: String, rapport: Object });
const premieres = computed(() => [...props.rapport.maladies].sort((a, b) => b.total - a.total).slice(0, 10));
const graphiques = computed(() => [
    { type: 'classement', titre: 'Dix premières maladies', etiquettes: premieres.value.map((m) => m.libelle), series: [{ nom: 'Cas', valeurs: premieres.value.map((m) => m.total) }] },
    {
        type: 'barres', titre: 'Cas par âge et sexe', etiquettes: props.rapport.tranches,
        series: [['Femmes', 'F'], ['Hommes', 'M']].map(([nom, sexe]) => ({ nom, valeurs: props.rapport.tranches.map((t) => props.rapport.maladies.reduce((n, m) => n + m.cas[t][sexe], 0)) })),
    },
]);
</script>

<template>
    <PageModule titre="Rapport sanitaire" sous-titre="Cas du mois par maladie, âge et sexe.">
        <template #actions>
            <Champ id="mois" class="-mt-2" type="month" label="Mois" :model-value="mois" @update:model-value="$event && router.get(route('diagnostics.rapport'), { mois: $event }, { preserveState: true })" />
            <Bouton externe class="self-end" :href="route('diagnostics.rapport.export', { mois })">Exporter en Excel</Bouton>
        </template>
        <div v-if="rapport.maladies.length" class="grid gap-5 lg:grid-cols-2"><Graphique v-for="g in graphiques" :key="g.titre" :graphique="g" /></div>
        <Carte titre="Maladies" aide="Un cas est compté pour chaque diagnostic posé dans le mois, à l'âge du patient ce jour-là.">
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="text-xs text-secondary-500">
                        <tr><th rowspan="2" class="px-3 py-2 text-left">Code</th><th rowspan="2" class="px-3 py-2 text-left">Maladie</th><th v-for="t in rapport.tranches" :key="t" colspan="2" class="border-l border-secondary-200 px-3 py-2">{{ t }}</th><th rowspan="2" class="border-l border-secondary-200 px-3 py-2 text-right">Confirmés</th><th rowspan="2" class="px-3 py-2 text-right">Total</th></tr>
                        <tr class="border-b border-secondary-200"><template v-for="t in rapport.tranches" :key="t"><th class="border-l border-secondary-200 px-3 py-1 text-right">M</th><th class="px-3 py-1 text-right">F</th></template></tr>
                    </thead>
                    <tbody class="divide-y divide-secondary-100 tabular-nums">
                        <tr v-if="!rapport.maladies.length"><td :colspan="4 + rapport.tranches.length * 2" class="px-3 py-6 text-center text-secondary-500">Aucun diagnostic ce mois-ci.</td></tr>
                        <tr v-for="m in rapport.maladies" :key="m.code">
                            <td class="px-3 py-2 font-semibold">{{ m.code }}</td>
                            <td class="px-3 py-2">{{ m.libelle }} <span v-if="m.a_declarer" class="ml-1 rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-800">À déclarer</span></td>
                            <template v-for="t in rapport.tranches" :key="t"><td class="border-l border-secondary-100 px-3 py-2 text-right">{{ m.cas[t].M }}</td><td class="px-3 py-2 text-right">{{ m.cas[t].F }}</td></template>
                            <td class="border-l border-secondary-100 px-3 py-2 text-right">{{ m.confirmes }}</td><td class="px-3 py-2 text-right font-semibold">{{ m.total }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <p v-if="rapport.sans_age" class="mt-3 text-xs text-amber-700">{{ rapport.sans_age }} cas sans âge ou sans sexe connu : comptés dans le total, pas dans les colonnes.</p>
        </Carte>
        <div v-if="Object.keys(rapport.indicateurs).length" class="grid gap-6 lg:grid-cols-3">
            <Carte v-for="(valeurs, titre) in rapport.indicateurs" :key="titre" :titre="titre">
                <dl class="divide-y divide-secondary-100 text-sm"><div v-for="(n, libelle) in valeurs" :key="libelle" class="flex justify-between py-2"><dt>{{ libelle }}</dt><dd class="font-semibold tabular-nums">{{ n }}</dd></div></dl>
            </Carte>
        </div>
    </PageModule>
</template>
