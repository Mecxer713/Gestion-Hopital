<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { computed, ref } from 'vue';
import { Bar, Doughnut, Line } from 'vue-chartjs';
import {
    ArcElement, BarElement, CategoryScale, Chart as ChartJS, Filler, Legend, LinearScale, LineElement, PointElement, Tooltip,
} from 'chart.js';

ChartJS.register(ArcElement, BarElement, CategoryScale, Filler, Legend, LinearScale, LineElement, PointElement, Tooltip);

/**
 * Dessine un graphique décrit par App\Support\Graphique : { type, titre, aide, unite, etiquettes, series: [{ nom, valeurs }] }.
 * Le bouton « Chiffres » donne les mêmes données en tableau.
 */
const props = defineProps({
    graphique: { type: Object, required: true },
    nu: Boolean, // sans cadre, dans une carte existante
});

// Six couleurs autour de la charte, dans un ordre lisible aussi par les daltoniens. Ne pas en ajouter.
const COULEURS = ['#168acb', '#e0672f', '#1ba39c', '#7a5bd6', '#c08a00', '#d6568f'];
const ENCRE = '#475467';
const GRILLE = '#eaeff5';

const chiffres = ref(false);
const g = computed(() => props.graphique);
const vide = computed(() => !g.value.series.some((s) => s.valeurs.some((v) => Number(v))));
const horizontal = computed(() => g.value.type === 'classement');
const parts = computed(() => g.value.type === 'parts');
const nombre = (v) => (v === null || v === undefined ? 'Non calculé' : `${Number(v).toLocaleString('fr-FR', { maximumFractionDigits: 2 })} ${g.value.unite || ''}`.trim());
const total = computed(() => (parts.value ? g.value.series[0].valeurs.reduce((a, b) => a + Number(b), 0) : 0));
const pourCent = (v) => `${Math.round((v * 100) / total.value)} %`;
const court = (texte, n = 26) => (texte.length > n ? `${texte.slice(0, n - 1)}…` : texte);
const hauteur = computed(() => (horizontal.value ? `${Math.max(140, g.value.etiquettes.length * 30 + 24)}px` : '260px'));

const donnees = computed(() => ({
    labels: g.value.etiquettes,
    datasets: g.value.series.map((s, i) => {
        const couleur = COULEURS[i % COULEURS.length];
        const commun = { label: s.nom, data: s.valeurs };
        if (parts.value) return { ...commun, backgroundColor: COULEURS, borderColor: '#fff', borderWidth: 2 };
        if (g.value.type === 'courbe') {
            return {
                ...commun, borderColor: couleur, borderWidth: 2, cubicInterpolationMode: 'monotone', pointRadius: g.value.etiquettes.length > 20 ? 0 : 4, pointHoverRadius: 6,
                pointBackgroundColor: couleur, pointBorderColor: '#fff', pointBorderWidth: 2, fill: g.value.series.length === 1, backgroundColor: `${couleur}1a`,
            };
        }
        const empile = g.value.type === 'empile';
        return { ...commun, backgroundColor: couleur, maxBarThickness: 24, borderRadius: empile ? 0 : 4, borderColor: '#fff', borderWidth: empile ? { top: 2 } : 0, borderSkipped: empile ? false : 'start' };
    }),
}));

const options = computed(() => {
    const valeurs = { beginAtZero: true, stacked: g.value.type === 'empile', border: { display: false }, grid: { color: GRILLE }, ticks: { color: ENCRE, font: { size: 11 }, maxTicksLimit: 6, ...(entiers.value ? { precision: 0 } : {}) } };
    const noms = { stacked: g.value.type === 'empile', grid: { display: false }, border: { color: '#d0d5dd' }, ticks: { color: ENCRE, font: { size: 11 }, autoSkip: !horizontal.value, maxRotation: 45 } };
    if (horizontal.value) noms.ticks.callback = (_, i) => court(g.value.etiquettes[i]);
    return {
        responsive: true,
        maintainAspectRatio: false,
        animation: { duration: 300 },
        indexAxis: horizontal.value ? 'y' : 'x',
        interaction: { mode: parts.value ? 'nearest' : 'index', intersect: parts.value, axis: horizontal.value ? 'y' : 'x' },
        cutout: '64%',
        layout: { padding: { right: horizontal.value ? 64 : 0 } },
        plugins: {
            legend: { display: !parts.value && g.value.series.length > 1, position: 'bottom', align: 'start', labels: { color: ENCRE, boxWidth: 10, boxHeight: 10, font: { size: 12 } } },
            tooltip: {
                backgroundColor: '#101827', titleColor: '#fff', bodyColor: '#eaeff5', padding: 12, cornerRadius: 8, boxPadding: 4,
                callbacks: { label: (c) => ` ${parts.value ? c.label : c.dataset.label} : ${nombre(c.raw)}` },
            },
        },
        scales: parts.value ? {} : horizontal.value ? { x: { ...valeurs, display: false }, y: noms } : { x: noms, y: valeurs },
    };
});
const entiers = computed(() => g.value.series.every((s) => s.valeurs.every((v) => Number.isInteger(Number(v ?? 0)))));

/** Écrit la valeur au bout de chaque barre d'un classement. */
const valeursAuBout = {
    id: 'valeursAuBout',
    afterDatasetsDraw(chart) {
        if (!horizontal.value) return;
        const { ctx } = chart;
        ctx.save();
        ctx.fillStyle = ENCRE;
        ctx.font = '600 11px "Inter Variable", sans-serif';
        ctx.textBaseline = 'middle';
        chart.getDatasetMeta(0).data.forEach((barre, i) => ctx.fillText(nombre(g.value.series[0].valeurs[i]), barre.x + 6, barre.y));
        ctx.restore();
    },
};
const dessin = computed(() => ({ courbe: Line, parts: Doughnut }[g.value.type] || Bar));
</script>

<template>
    <section :class="nu ? '' : 'rounded-2xl border border-secondary-200 bg-white p-5 shadow-sm'" class="min-w-0">
        <div class="mb-4 flex items-start justify-between gap-3">
            <div class="min-w-0">
                <h3 class="text-base font-semibold text-secondary-900">{{ g.titre }}</h3>
                <p v-if="g.aide" class="mt-0.5 text-xs text-secondary-500">{{ g.aide }}</p>
            </div>
            <button v-if="!vide" type="button" class="shrink-0 rounded-lg px-2 py-1 text-xs font-semibold text-primary-600 hover:bg-primary-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-primary-600" :aria-pressed="chiffres" @click="chiffres = !chiffres">
                {{ chiffres ? 'Graphique' : 'Chiffres' }}
            </button>
        </div>
        <p v-if="vide" class="py-14 text-center text-sm text-secondary-500">Aucune donnée sur cette période.</p>
        <div v-else-if="chiffres" class="max-h-80 overflow-auto">
            <table class="min-w-full text-sm">
                <thead><tr class="border-b border-secondary-200 text-xs text-secondary-500"><th class="px-2 py-1.5"></th><th v-for="s in g.series" :key="s.nom" class="px-2 py-1.5 text-right font-semibold">{{ s.nom }}</th></tr></thead>
                <tbody class="divide-y divide-secondary-100 text-secondary-800">
                    <tr v-for="(e, i) in g.etiquettes" :key="i"><td class="px-2 py-1.5">{{ e }}</td><td v-for="s in g.series" :key="s.nom" class="px-2 py-1.5 text-right tabular-nums">{{ nombre(s.valeurs[i]) }}</td></tr>
                </tbody>
            </table>
        </div>
        <div v-else-if="parts" class="flex flex-wrap items-center gap-6">
            <div class="h-44 w-44 shrink-0"><Doughnut :data="donnees" :options="options" :aria-label="g.titre" /></div>
            <ul class="min-w-[13rem] flex-1 space-y-2 text-sm">
                <li v-for="(e, i) in g.etiquettes" :key="e" class="flex items-center gap-2">
                    <span class="h-2.5 w-2.5 shrink-0 rounded-sm" :style="{ backgroundColor: COULEURS[i] }"></span>
                    <span class="flex-1 text-secondary-700">{{ e }}</span>
                    <span class="whitespace-nowrap font-semibold tabular-nums text-secondary-900">{{ nombre(g.series[0].valeurs[i]) }}</span>
                    <span class="w-11 text-right tabular-nums text-secondary-500">{{ pourCent(g.series[0].valeurs[i]) }}</span>
                </li>
            </ul>
        </div>
        <div v-else class="relative" :style="{ height: hauteur }">
            <component :is="dessin" :data="donnees" :options="options" :plugins="[valeursAuBout]" :aria-label="g.titre" />
        </div>
    </section>
</template>
