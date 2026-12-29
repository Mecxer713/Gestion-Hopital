<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { computed } from 'vue';
import { ChevronLeft, ChevronRight, Calendar as CalendarIcon, Filter, Search, User, Download } from 'lucide-vue-next';
import dayjs from 'dayjs';
import Bouton from '@/Components/Bouton.vue';

const props = defineProps({
    currentDate: { type: Object, required: true },
    viewMode: { type: String, required: true },
    medecins: { type: Array, default: () => [] },
    statuts: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({}) },
    excel: String, // adresse de l'export, si la personne en a le droit
});

const emit = defineEmits(['update:viewMode', 'update:filters', 'prev', 'next', 'today', 'search']);

const title = computed(() => {
    const d = dayjs(props.currentDate);
    if (props.viewMode === 'month') return d.format('MMMM YYYY');
    if (props.viewMode === 'week') return `Semaine du ${d.startOf('week').format('DD MMM')}`;
    if (props.viewMode === 'day') return d.format('dddd DD MMMM YYYY');
    return d.format('MMMM YYYY'); // planning
});
</script>

<template>
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 p-4 bg-white border-b border-secondary-200">
        
        <!-- Left: Navigation -->
        <div class="flex items-center gap-3">
            <div class="flex items-center rounded-xl border border-secondary-200 bg-secondary-50 p-1">
                <button
                    v-for="mode in ['month', 'week', 'day', 'planning']"
                    :key="mode"
                    @click="emit('update:viewMode', mode)"
                    class="px-3 py-1.5 text-xs font-semibold rounded-lg transition-colors capitalize"
                    :class="viewMode === mode ? 'bg-white text-primary-700 shadow-sm border border-secondary-200/50' : 'text-secondary-600 hover:text-secondary-900'"
                >
                    {{ mode === 'month' ? 'Mois' : mode === 'week' ? 'Semaine' : mode === 'day' ? 'Jour' : 'Planning' }}
                </button>
            </div>

            <div class="h-6 w-px bg-secondary-200 hidden md:block"></div>

            <div class="flex items-center gap-2">
                <button
                    @click="emit('prev')"
                    class="p-1.5 rounded-lg text-secondary-500 hover:bg-secondary-100 hover:text-secondary-700 transition-colors"
                >
                    <ChevronLeft class="w-5 h-5" />
                </button>
                <button
                    @click="emit('today')"
                    class="px-3 py-1.5 text-xs font-semibold rounded-lg border border-secondary-200 bg-white text-secondary-700 hover:bg-secondary-50 transition-colors"
                >
                    Aujourd'hui
                </button>
                <button
                    @click="emit('next')"
                    class="p-1.5 rounded-lg text-secondary-500 hover:bg-secondary-100 hover:text-secondary-700 transition-colors"
                >
                    <ChevronRight class="w-5 h-5" />
                </button>
            </div>

            <h2 class="text-lg font-bold text-secondary-900 ml-2 capitalize">{{ title }}</h2>
        </div>

        <!-- Right: Filters -->
        <div class="flex flex-wrap items-center gap-3">
            
            <!-- Médecin Filter -->
            <div class="relative">
                <User class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-secondary-400" />
                <select
                    :value="filters.medecin_id || ''"
                    @change="emit('update:filters', { ...filters, medecin_id: $event.target.value })"
                    class="pl-9 pr-8 py-2 text-sm rounded-xl border-secondary-200 bg-white text-secondary-700 focus:ring-primary-500 focus:border-primary-500 appearance-none shadow-sm cursor-pointer hover:bg-secondary-50 transition-colors"
                >
                    <option value="">Tous les médecins</option>
                    <option v-for="m in medecins" :key="m.id" :value="m.id">Dr. {{ m.name }}</option>
                </select>
            </div>

            <!-- Statut Filter -->
            <div class="relative">
                <Filter class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-secondary-400" />
                <select
                    :value="filters.statut || ''"
                    @change="emit('update:filters', { ...filters, statut: $event.target.value })"
                    class="pl-9 pr-8 py-2 text-sm rounded-xl border-secondary-200 bg-white text-secondary-700 focus:ring-primary-500 focus:border-primary-500 appearance-none shadow-sm cursor-pointer hover:bg-secondary-50 transition-colors"
                >
                    <option value="">Tous les statuts</option>
                    <option v-for="s in statuts" :key="s" :value="s">{{ s }}</option>
                </select>
            </div>
            <Bouton v-if="excel" variante="neutre" externe :href="excel"><Download class="h-4 w-4" />Exporter</Bouton>
        </div>
    </div>
</template>
