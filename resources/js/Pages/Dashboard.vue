<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    stats: Object,
    recent_factures: Array,
    recent_patients: Array,
    chart_data: Object,
});

import { Line, Bar } from 'vue-chartjs'
import { Chart as ChartJS, CategoryScale, LinearScale, PointElement, LineElement, BarElement, Title, Tooltip, Legend } from 'chart.js'

ChartJS.register(CategoryScale, LinearScale, PointElement, LineElement, BarElement, Title, Tooltip, Legend)

// Calcul du pourcentage d'occupation
const occupationRate = computed(() => {
    if (!props.stats.lits_total || props.stats.lits_total === 0) return 0;
    return Math.round((props.stats.lits_occupes / props.stats.lits_total) * 100);
});

const revenusChartData = computed(() => ({
    labels: props.chart_data?.labels || [],
    datasets: [
        {
            label: 'Revenus ($)',
            backgroundColor: '#0ea5e9',
            borderColor: '#0ea5e9',
            data: props.chart_data?.revenus || [],
            tension: 0.4
        }
    ]
}));

const patientsChartData = computed(() => ({
    labels: props.chart_data?.labels || [],
    datasets: [
        {
            label: 'Nouveaux Patients',
            backgroundColor: '#10b981',
            data: props.chart_data?.patients || [],
        }
    ]
}));

const chartOptions = {
    responsive: true,
    maintainAspectRatio: false,
};
</script>

<template>
    <Head title="Tableau de bord" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <h2 class="font-bold text-2xl text-secondary-900 tracking-tight">Vue d'Ensemble</h2>
                <div class="flex items-center space-x-2 text-sm text-secondary-500">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                    <span>{{ new Date().toLocaleDateString('fr-FR', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' }) }}</span>
                </div>
            </div>
        </template>

        <div class="py-10">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-8">
                
                <!-- KPIs Grid -->
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4 md:gap-6">
                    <!-- KPI 1 : Revenus -->
                    <div class="rounded-2xl border border-secondary-200 bg-white p-5 md:p-6 shadow-sm hover:shadow-md transition-shadow">
                        <div class="flex items-center justify-center w-12 h-12 bg-secondary-100 rounded-xl mb-5">
                            <svg class="w-6 h-6 text-primary-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                        <div class="flex items-end justify-between">
                            <div>
                                <h4 class="text-title-sm font-bold text-secondary-900 text-3xl">{{ stats.revenus }} $</h4>
                                <span class="text-sm font-medium text-secondary-500 mt-2 block">Recettes (Total)</span>
                            </div>
                            <span class="flex items-center gap-1 rounded-full bg-success-50 py-0.5 pl-2 pr-2.5 text-sm font-medium text-success-600">
                                Factures Payées
                            </span>
                        </div>
                    </div>

                    <!-- KPI 2 : Patients -->
                    <div class="rounded-2xl border border-secondary-200 bg-white p-5 md:p-6 shadow-sm hover:shadow-md transition-shadow">
                        <div class="flex items-center justify-center w-12 h-12 bg-secondary-100 rounded-xl mb-5">
                            <svg class="w-6 h-6 text-primary-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                            </svg>
                        </div>
                        <div class="flex items-end justify-between">
                            <div>
                                <h4 class="text-title-sm font-bold text-secondary-900 text-3xl">{{ stats.patients }}</h4>
                                <span class="text-sm font-medium text-secondary-500 mt-2 block">Patients Inscrits</span>
                            </div>
                            <span class="flex items-center gap-1 rounded-full bg-success-50 py-0.5 pl-2 pr-2.5 text-sm font-medium text-success-600">
                                Fiches actives
                            </span>
                        </div>
                    </div>

                    <!-- KPI 3 : Consultations -->
                    <div class="rounded-2xl border border-secondary-200 bg-white p-5 md:p-6 shadow-sm hover:shadow-md transition-shadow">
                        <div class="flex items-center justify-center w-12 h-12 bg-secondary-100 rounded-xl mb-5">
                            <svg class="w-6 h-6 text-primary-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
                            </svg>
                        </div>
                        <div class="flex items-end justify-between">
                            <div>
                                <h4 class="text-title-sm font-bold text-secondary-900 text-3xl">{{ stats.consultations }}</h4>
                                <span class="text-sm font-medium text-secondary-500 mt-2 block">Consultations</span>
                            </div>
                            <span class="flex items-center gap-1 rounded-full bg-warning-50 py-0.5 pl-2 pr-2.5 text-sm font-medium text-warning-600">
                                Ce mois
                            </span>
                        </div>
                    </div>

                    <!-- KPI 4 : Occupation des Chambres -->
                    <div class="rounded-2xl border border-secondary-200 bg-white p-5 md:p-6 shadow-sm hover:shadow-md transition-shadow flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-center w-12 h-12 bg-secondary-100 rounded-xl mb-5">
                                <svg class="w-6 h-6 text-primary-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                                </svg>
                            </div>
                            <div class="flex items-end justify-between">
                                <div>
                                    <h4 class="text-title-sm font-bold text-secondary-900 text-3xl">{{ occupationRate }}%</h4>
                                    <span class="text-sm font-medium text-secondary-500 mt-2 block">Taux d'occupation</span>
                                </div>
                                <span class="flex items-center gap-1 rounded-full bg-danger-50 py-0.5 pl-2 pr-2.5 text-sm font-medium text-danger-600">
                                    {{ stats.lits_occupes }}/{{ stats.lits_total }}
                                </span>
                            </div>
                        </div>
                        <div class="mt-4">
                            <div class="w-full bg-secondary-100 rounded-full h-1.5">
                                <div class="bg-primary-600 h-1.5 rounded-full transition-all duration-500" :style="{ width: occupationRate + '%' }"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Graphiques -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                    <div class="bg-white rounded-3xl shadow-sm border border-secondary-200 p-6">
                        <h3 class="text-lg font-bold text-secondary-900 mb-4">Évolution des Revenus (6 mois)</h3>
                        <div class="h-64">
                            <Line v-if="chart_data" :data="revenusChartData" :options="chartOptions" />
                        </div>
                    </div>
                    
                    <div class="bg-white rounded-3xl shadow-sm border border-secondary-200 p-6">
                        <h3 class="text-lg font-bold text-secondary-900 mb-4">Nouveaux Patients (6 mois)</h3>
                        <div class="h-64">
                            <Bar v-if="chart_data" :data="patientsChartData" :options="chartOptions" />
                        </div>
                    </div>
                </div>

                <!-- Sections d'Activité -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                    
                    <!-- Dernières Factures -->
                    <div class="bg-white rounded-3xl shadow-sm border border-secondary-200 overflow-hidden">
                        <div class="p-6 border-b border-secondary-100 flex justify-between items-center bg-secondary-50/50">
                            <h3 class="text-lg font-bold text-secondary-900">Dernières Factures</h3>
                            <Link :href="route('factures.index')" class="text-sm text-primary-600 hover:text-primary-800 font-medium">Voir tout</Link>
                        </div>
                        <ul class="divide-y divide-secondary-100">
                            <li v-for="facture in recent_factures" :key="facture.id" class="p-4 hover:bg-secondary-50 transition-colors">
                                <div class="flex items-center justify-between">
                                    <div class="flex flex-col">
                                        <span class="text-sm font-bold text-secondary-900">{{ facture.nom_patient }}</span>
                                        <span class="text-xs text-secondary-500">{{ facture.motif }} - {{ facture.num_facture }}</span>
                                    </div>
                                    <div class="text-right flex flex-col items-end">
                                        <span class="text-sm font-bold text-secondary-900">{{ facture.montant_total }} $</span>
                                        <span class="mt-1 inline-flex px-2 py-0.5 rounded-full text-[10px] font-medium" :class="{
                                            'bg-emerald-100 text-emerald-800': facture.statut === 'Payée',
                                            'bg-amber-100 text-amber-800': facture.statut === 'En attente',
                                            'bg-rose-100 text-rose-800': facture.statut === 'Annulée'
                                        }">
                                            {{ facture.statut }}
                                        </span>
                                    </div>
                                </div>
                            </li>
                            <li v-if="recent_factures.length === 0" class="p-8 text-center text-secondary-500 text-sm">
                                Aucune facture récente.
                            </li>
                        </ul>
                    </div>

                    <!-- Derniers Patients -->
                    <div class="bg-white rounded-3xl shadow-sm border border-secondary-200 overflow-hidden">
                        <div class="p-6 border-b border-secondary-100 flex justify-between items-center bg-secondary-50/50">
                            <h3 class="text-lg font-bold text-secondary-900">Nouveaux Patients</h3>
                            <Link :href="route('patients.index')" class="text-sm text-primary-600 hover:text-primary-800 font-medium">Voir tout</Link>
                        </div>
                        <ul class="divide-y divide-secondary-100">
                            <li v-for="patient in recent_patients" :key="patient.id" class="p-4 flex items-center hover:bg-secondary-50 transition-colors">
                                <div class="flex-shrink-0 h-10 w-10 bg-primary-100 text-primary-600 rounded-full flex items-center justify-center font-bold text-lg">
                                    {{ patient.nom_patient.charAt(0) }}
                                </div>
                                <div class="ml-4 flex-1">
                                    <p class="text-sm font-bold text-secondary-900">{{ patient.nom_patient }}</p>
                                    <p class="text-xs text-secondary-500">{{ patient.numero_telephone || 'Sans téléphone' }}</p>
                                </div>
                                <div>
                                    <span class="text-xs text-secondary-400">{{ new Date(patient.created_at).toLocaleDateString('fr-FR') }}</span>
                                </div>
                            </li>
                            <li v-if="recent_patients.length === 0" class="p-8 text-center text-secondary-500 text-sm">
                                Aucun patient récent.
                            </li>
                        </ul>
                    </div>

                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
