<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { computed } from 'vue';
import { Clock, User, AlertCircle } from 'lucide-vue-next';

const props = defineProps({
    event: { type: Object, required: true },
    viewMode: { type: String, default: 'month' },
});

const isUrgent = computed(() => {
    // Si < 30min et Planifié/Confirmé
    if (!['Planifié', 'Confirmé'].includes(props.event.statut)) return false;
    const diff = new Date(props.event.start).getTime() - Date.now();
    return diff > 0 && diff < 30 * 60000;
});
</script>

<template>
    <div
        class="group relative flex flex-col w-full h-full p-1 sm:p-1.5 rounded-lg border-l-4 text-xs font-medium cursor-pointer transition-all hover:shadow-md hover:-translate-y-px overflow-hidden"
        :style="{
            backgroundColor: event.color.bg,
            borderLeftColor: event.color.border,
            color: event.color.text
        }"
    >
        <!-- Content based on view mode -->
        <template v-if="viewMode === 'month'">
            <div class="flex items-center gap-1 truncate">
                <span class="font-bold flex-shrink-0">{{ new Date(event.start).toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' }) }}</span>
                <span class="truncate">{{ event.patient }}</span>
            </div>
        </template>
        
        <template v-else>
            <div class="flex items-center justify-between gap-1 mb-0.5">
                <span class="font-bold">{{ new Date(event.start).toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' }) }}</span>
                <AlertCircle v-if="isUrgent" class="w-3 h-3 text-danger-500 animate-pulse" />
            </div>
            <div class="font-bold truncate text-sm leading-tight">{{ event.patient }}</div>
            <div class="truncate opacity-90">Dr. {{ event.medecin }}</div>
            <div v-if="event.type_consultation" class="mt-auto pt-1 text-[10px] uppercase tracking-wider opacity-75 truncate">
                {{ event.type_consultation }}
            </div>
        </template>

        <!-- Tooltip on hover -->
        <div class="pointer-events-none absolute left-full top-0 ml-2 w-64 p-3 bg-white border border-secondary-200 rounded-xl shadow-xl z-50 opacity-0 group-hover:opacity-100 transition-opacity duration-200 scale-95 group-hover:scale-100 hidden sm:block">
            <div class="flex items-center gap-2 mb-2">
                <div class="w-3 h-3 rounded-full" :style="{ backgroundColor: event.color.border }"></div>
                <span class="font-bold text-secondary-900">{{ event.statut }}</span>
            </div>
            <p class="text-sm font-bold text-secondary-900 mb-1">{{ event.patient }}</p>
            <div class="space-y-1 text-xs text-secondary-600">
                <p class="flex items-center gap-1.5"><Clock class="w-3.5 h-3.5 text-secondary-400" /> {{ event.date_heure }} - {{ event.date_heure_fin?.split('T')[1] }}</p>
                <p class="flex items-center gap-1.5"><User class="w-3.5 h-3.5 text-secondary-400" /> Dr. {{ event.medecin }}</p>
                <p v-if="event.type_consultation"><strong>Type:</strong> {{ event.type_consultation }}</p>
                <p v-if="event.motif"><strong>Motif:</strong> <span class="line-clamp-2">{{ event.motif }}</span></p>
                <p v-if="event.salle"><strong>Salle:</strong> {{ event.salle }}</p>
            </div>
        </div>
    </div>
</template>
