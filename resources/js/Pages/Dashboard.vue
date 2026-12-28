<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Deferred, Head, Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import ChoixPeriode from '@/Components/ChoixPeriode.vue';
import Graphique from '@/Components/Graphique.vue';
import { peutRoute } from '@/droits';
import { 
    TrendingUp, Users, Calendar, CreditCard, Building2,
    Plus, ArrowRight, Activity
} from 'lucide-vue-next';

const props = defineProps({
    stats: Object,
    alertes_stock: Object,
    recent_factures: Array,
    recent_patients: Array,
    chart_data: Object,
    periode: Object,
    choix: Object,
    graphiques: Array, // chargés après la page
});
const chargement = ref(false);

import { Line, Bar } from 'vue-chartjs';
import {
    Chart as ChartJS,
    CategoryScale, LinearScale, PointElement, LineElement,
    BarElement, Title, Tooltip, Legend, Filler
} from 'chart.js';

ChartJS.register(CategoryScale, LinearScale, PointElement, LineElement, BarElement, Title, Tooltip, Legend, Filler);

import { useI18n } from 'vue-i18n';

const { t, locale } = useI18n({ useScope: 'global' });

// Occupation rate
const occupationRate = computed(() => {
    if (!props.stats?.lits_total || props.stats.lits_total === 0) return 0;
    return Math.round((props.stats.lits_occupes / props.stats.lits_total) * 100);
});

const occupationColor = computed(() => {
    if (occupationRate.value >= 90) return 'text-danger-600';
    if (occupationRate.value >= 70) return 'text-warning-600';
    return 'text-success-600';
});

const occupationBarColor = computed(() => {
    if (occupationRate.value >= 90) return 'bg-danger-500';
    if (occupationRate.value >= 70) return 'bg-warning-500';
    return 'bg-success-500';
});

// KPI config
const kpiCards = computed(() => {
    const _lang = locale.value;
    return [
        {
            cle: 'revenus',
            title: t('dashboard_page.total_revenue'),
            value: Object.entries(props.stats?.revenus || {}).map(([d, total]) => `${Number(total).toFixed(2)} ${d}`).join(' · ') || `0.00 ${props.stats?.devise}`,
            subtitle: t('dashboard_page.paid_invoices'),
            icon: CreditCard,
            gradient: 'from-emerald-500 to-accent-600',
            bg: 'bg-emerald-50',
            iconColor: 'text-emerald-600',
            badgeBg: 'bg-emerald-100 text-emerald-700',
        },
        {
            cle: 'patients',
            title: t('dashboard_page.registered_patients'),
            value: props.stats?.patients || 0,
            subtitle: t('dashboard_page.active_files'),
            icon: Users,
            gradient: 'from-primary-500 to-primary-700',
            bg: 'bg-primary-50',
            iconColor: 'text-primary-600',
            badgeBg: 'bg-primary-100 text-primary-700',
        },
        {
            cle: 'consultations',
            title: t('dashboard_page.consultations'),
            value: props.stats?.consultations || 0,
            subtitle: t('dashboard_page.this_month'),
            icon: Calendar,
            gradient: 'from-accent-500 to-accent-600',
            bg: 'bg-accent-50',
            iconColor: 'text-accent-600',
            badgeBg: 'bg-accent-100 text-accent-700',
        },
        {
            cle: 'lits_total',
            title: t('dashboard_page.occupancy_rate'),
            value: occupationRate.value + '%',
            subtitle: `${props.stats?.lits_occupes || 0} / ${props.stats?.lits_total || 0} ${t('dashboard_page.beds')}`,
            icon: Building2,
            gradient: 'from-amber-500 to-orange-600',
            bg: 'bg-amber-50',
            iconColor: 'text-amber-600',
            badgeBg: 'bg-amber-100 text-amber-700',
            isOccupation: true,
        },
    // Un chiffre que la personne n'a pas le droit de voir n'est pas envoyé.
    ].filter((k) => props.stats?.[k.cle] !== undefined);
});

// Quick Actions
const quickActions = computed(() => {
    const _lang = locale.value;
    return [
        { label: t('nav.items.patients'), route: 'patients.create', gradient: 'from-primary-500 to-primary-700', icon: Users },
        { label: t('nav.items.consultations'), route: 'consultations.create', gradient: 'from-accent-500 to-accent-700', icon: Calendar },
        { label: t('nav.items.billing'), route: 'factures.create', gradient: 'from-emerald-500 to-emerald-700', icon: CreditCard },
    ].filter((a) => peutRoute(a.route));
});

// Chart options
const lineChartOptions = {
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
        legend: { display: false },
        tooltip: {
            backgroundColor: '#101827',
            titleColor: '#fff',
            bodyColor: '#98a2b3',
            padding: 12,
            cornerRadius: 8,
            displayColors: false,
        },
    },
    scales: {
        x: { grid: { display: false }, ticks: { color: '#98a2b3', font: { size: 11 } } },
        y: { grid: { color: '#eaeff5' }, ticks: { color: '#98a2b3', font: { size: 11 } } },
    },
    elements: {
        line: { tension: 0.4 },
        point: { radius: 3, hoverRadius: 6, borderWidth: 2 },
    },
};

const barChartOptions = {
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
        legend: { display: false },
        tooltip: {
            backgroundColor: '#101827',
            titleColor: '#fff',
            bodyColor: '#98a2b3',
            padding: 12,
            cornerRadius: 8,
            displayColors: false,
        },
    },
    scales: {
        x: { grid: { display: false }, ticks: { color: '#98a2b3', font: { size: 11 } } },
        y: { grid: { color: '#eaeff5' }, ticks: { color: '#98a2b3', font: { size: 11 } } },
    },
    borderRadius: 6,
};

const revenusChartData = computed(() => ({
    labels: props.chart_data?.labels || [],
    datasets: [{
        label: `Revenus (${props.stats?.devise})`,
        borderColor: '#24b8b0',
        backgroundColor: 'rgba(36,184,176,0.10)',
        fill: true,
        data: props.chart_data?.revenus || [],
        pointBackgroundColor: '#fff',
        pointBorderColor: '#24b8b0',
    }],
}));

const patientsChartData = computed(() => ({
    labels: props.chart_data?.labels || [],
    datasets: [{
        label: 'Nouveaux Patients',
        backgroundColor: '#168acb',
        borderRadius: 6,
        data: props.chart_data?.patients || [],
    }],
}));
</script>

<template>
    <Head :title="$t('nav.items.dashboard')" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="font-bold text-2xl text-secondary-900 tracking-tight">{{ $t('dashboard_page.overview') }}</h2>
                    <p class="text-sm text-secondary-400 mt-0.5 flex items-center gap-1.5">
                        <Activity class="w-3.5 h-3.5" />
                        {{ new Date().toLocaleDateString(locale === 'en' ? 'en-US' : 'fr-FR', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' }) }}
                    </p>
                </div>

                <!-- Quick Actions -->
                <div class="hidden sm:flex items-center gap-2">
                    <Link
                        v-for="action in quickActions"
                        :key="action.route"
                        :href="route(action.route)"
                        class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-sm font-semibold text-white bg-gradient-to-r shadow-sm hover:shadow-md hover:-translate-y-0.5 transition-all duration-200"
                        :class="action.gradient"
                    >
                        <Plus class="w-4 h-4" />
                        {{ action.label }}
                    </Link>
                </div>
            </div>
        </template>

        <div class="space-y-6">

            <!-- Alertes pharmacie -->
            <Link
                v-if="alertes_stock && (alertes_stock.stock_faible || alertes_stock.perimes)"
                :href="route('produits.index')"
                class="flex flex-wrap items-center gap-x-6 gap-y-1 rounded-2xl border border-amber-200 bg-amber-50 px-5 py-3 text-sm font-semibold text-amber-800 hover:bg-amber-100 transition-colors"
            >
                <span v-if="alertes_stock.stock_faible">{{ $t('dashboard_page.low_stock', { n: alertes_stock.stock_faible }) }}</span>
                <span v-if="alertes_stock.perimes" class="text-danger-700">{{ $t('dashboard_page.expired_products', { n: alertes_stock.perimes }) }}</span>
            </Link>

            <!-- KPIs Grid -->
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div
                    v-for="(kpi, index) in kpiCards"
                    :key="kpi.title"
                    class="relative rounded-2xl border border-secondary-200 bg-white p-5 shadow-sm hover:shadow-md hover:-translate-y-0.5 transition-all duration-200 overflow-hidden group"
                    :style="{ animationDelay: `${index * 80}ms` }"
                >
                    <!-- Background decoration -->
                    <div class="absolute -right-4 -top-4 w-20 h-20 rounded-full opacity-5 bg-gradient-to-br transition-all duration-300 group-hover:opacity-10 group-hover:scale-110" :class="kpi.gradient"></div>

                    <div class="flex items-start justify-between mb-4">
                        <div class="flex items-center justify-center w-11 h-11 rounded-xl" :class="kpi.bg">
                            <component :is="kpi.icon" class="w-5 h-5" :class="kpi.iconColor" />
                        </div>
                    </div>

                    <h4 class="text-2xl font-bold text-secondary-900 leading-tight">{{ kpi.value }}</h4>
                    <p class="text-sm text-secondary-500 mt-1.5">{{ kpi.title }}</p>
                    <p class="text-xs text-secondary-400 mt-0.5">{{ kpi.subtitle }}</p>

                    <!-- Occupation bar -->
                    <div v-if="kpi.isOccupation" class="mt-3">
                        <div class="w-full bg-secondary-100 rounded-full h-1.5 overflow-hidden">
                            <div
                                class="h-1.5 rounded-full transition-all duration-700 ease-out"
                                :class="occupationBarColor"
                                :style="{ width: occupationRate + '%' }"
                            ></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Charts Row -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                <!-- Revenue Chart -->
                <div v-if="stats?.revenus" class="bg-white rounded-2xl shadow-sm border border-secondary-200 p-5">
                    <div class="flex items-center justify-between mb-5">
                        <div>
                            <h3 class="text-base font-bold text-secondary-900">{{ $t('dashboard_page.revenue_trend') }}</h3>
                            <p class="text-xs text-secondary-400 mt-0.5">{{ $t('dashboard_page.last_6_months') }}</p>
                        </div>
                        <span class="inline-flex items-center gap-1 text-xs font-semibold px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700">
                            <TrendingUp class="w-3 h-3" />
                            {{ $t('dashboard_page.trend') }}
                        </span>
                    </div>
                    <div class="h-56">
                        <Line v-if="chart_data" :data="revenusChartData" :options="lineChartOptions" />
                    </div>
                </div>

                <!-- Patients Chart -->
                <div v-if="peutRoute('patients.index')" class="bg-white rounded-2xl shadow-sm border border-secondary-200 p-5">
                    <div class="flex items-center justify-between mb-5">
                        <div>
                            <h3 class="text-base font-bold text-secondary-900">{{ $t('dashboard_page.new_patients') }}</h3>
                            <p class="text-xs text-secondary-400 mt-0.5">{{ $t('dashboard_page.last_6_months') }}</p>
                        </div>
                        <span class="inline-flex items-center gap-1 text-xs font-semibold px-2.5 py-1 rounded-full bg-primary-50 text-primary-700">
                            <Users class="w-3 h-3" />
                            {{ $t('dashboard_page.registered') }}
                        </span>
                    </div>
                    <div class="h-56">
                        <Bar v-if="chart_data" :data="patientsChartData" :options="barChartOptions" />
                    </div>
                </div>
            </div>

            <!-- Graphiques des modules que cette personne peut consulter -->
            <Deferred data="graphiques">
                <template #fallback>
                    <div class="grid grid-cols-1 gap-5 lg:grid-cols-2" aria-hidden="true"><div v-for="n in 4" :key="n" class="h-80 animate-pulse rounded-2xl bg-secondary-100"></div></div>
                </template>
                <section v-if="graphiques?.length">
                    <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
                        <div>
                            <h3 class="text-lg font-bold text-secondary-900">{{ $t('dashboard_page.activity') }}</h3>
                            <p class="text-sm text-secondary-500">{{ periode.texte }}</p>
                        </div>
                        <ChoixPeriode :periode="periode" :choix="choix" :adresse="route('dashboard')" :seulement="['graphiques', 'periode']" @charge="chargement = $event" />
                    </div>
                    <div class="grid grid-cols-1 gap-5 transition-opacity lg:grid-cols-2" :class="{ 'opacity-50': chargement }">
                        <Graphique v-for="g in graphiques" :key="g.titre" :graphique="g" />
                    </div>
                </section>
            </Deferred>

            <!-- Activity Tables -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">

                <!-- Dernières Factures -->
                <div v-if="peutRoute('factures.index')" class="bg-white rounded-2xl shadow-sm border border-secondary-200 overflow-hidden">
                    <div class="px-5 py-4 border-b border-secondary-100 flex justify-between items-center">
                        <div>
                            <h3 class="text-base font-bold text-secondary-900">{{ $t('dashboard_page.recent_invoices') }}</h3>
                            <p class="text-xs text-secondary-400 mt-0.5">{{ $t('dashboard_page.recent_transactions') }}</p>
                        </div>
                        <Link :href="route('factures.index')" class="inline-flex items-center gap-1 text-sm text-primary-600 hover:text-primary-700 font-semibold transition-colors">
                            {{ $t('dashboard_page.view_all') }} <ArrowRight class="w-3.5 h-3.5" />
                        </Link>
                    </div>
                    <ul class="divide-y divide-secondary-50">
                        <li v-for="facture in recent_factures" :key="facture.id" class="px-5 py-3.5 hover:bg-secondary-50/50 transition-colors">
                            <div class="flex items-center justify-between">
                                <div class="flex flex-col min-w-0">
                                    <span class="text-sm font-semibold text-secondary-900 truncate">{{ facture.nom_patient }}</span>
                                    <span class="text-xs text-secondary-400 mt-0.5 truncate">{{ facture.motif }} · {{ facture.num_facture }}</span>
                                </div>
                                <div class="text-right flex flex-col items-end ml-4 flex-shrink-0">
                                    <span class="text-sm font-bold text-secondary-900">{{ facture.montant_total }} {{ facture.devise || stats.devise }}</span>
                                    <span class="mt-1 inline-flex px-2 py-0.5 rounded-full text-[10px] font-semibold" :class="{
                                        'bg-emerald-50 text-emerald-700': facture.statut === 'Payée',
                                        'bg-amber-50 text-amber-700': facture.statut === 'En attente',
                                        'bg-danger-50 text-danger-700': facture.statut === 'Annulée'
                                    }">
                                        {{ facture.statut }}
                                    </span>
                                </div>
                            </div>
                        </li>
                        <li v-if="!recent_factures?.length" class="px-5 py-12 text-center">
                            <p class="text-sm text-secondary-400">{{ $t('dashboard_page.no_recent_invoices') }}</p>
                        </li>
                    </ul>
                </div>

                <!-- Derniers Patients -->
                <div v-if="peutRoute('patients.index')" class="bg-white rounded-2xl shadow-sm border border-secondary-200 overflow-hidden">
                    <div class="px-5 py-4 border-b border-secondary-100 flex justify-between items-center">
                        <div>
                            <h3 class="text-base font-bold text-secondary-900">{{ $t('dashboard_page.new_patients') }}</h3>
                            <p class="text-xs text-secondary-400 mt-0.5">{{ $t('dashboard_page.recent_registrations') }}</p>
                        </div>
                        <Link :href="route('patients.index')" class="inline-flex items-center gap-1 text-sm text-primary-600 hover:text-primary-700 font-semibold transition-colors">
                            {{ $t('dashboard_page.view_all') }} <ArrowRight class="w-3.5 h-3.5" />
                        </Link>
                    </div>
                    <ul class="divide-y divide-secondary-50">
                        <li v-for="patient in recent_patients" :key="patient.id" class="px-5 py-3.5 flex items-center gap-3 hover:bg-secondary-50/50 transition-colors">
                            <div class="flex-shrink-0 h-9 w-9 bg-gradient-to-br from-primary-100 to-primary-200 text-primary-700 rounded-xl flex items-center justify-center font-bold text-sm shadow-sm">
                                {{ (patient.nom_pat || patient.nom_patient)?.charAt(0)?.toUpperCase() || 'P' }}
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-semibold text-secondary-900 truncate">{{ patient.nom_pat || patient.nom_patient || 'Patient' }}</p>
                                <p class="text-xs text-secondary-400 truncate">{{ patient.tel_pat || patient.numero_telephone || $t('dashboard_page.no_phone') }}</p>
                            </div>
                            <span class="text-xs text-secondary-400 flex-shrink-0">
                                {{ new Date(patient.created_at).toLocaleDateString(locale === 'en' ? 'en-US' : 'fr-FR') }}
                            </span>
                        </li>
                        <li v-if="!recent_patients?.length" class="px-5 py-12 text-center">
                            <p class="text-sm text-secondary-400">{{ $t('dashboard_page.no_recent_patients') }}</p>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
