<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { computed } from 'vue';
import dayjs from 'dayjs';
import isoWeek from 'dayjs/plugin/isoWeek';
import isBetween from 'dayjs/plugin/isBetween';
import isSameOrBefore from 'dayjs/plugin/isSameOrBefore';
import isSameOrAfter from 'dayjs/plugin/isSameOrAfter';
import EventBlock from './EventBlock.vue';
import { Calendar } from 'lucide-vue-next';

dayjs.extend(isoWeek);
dayjs.extend(isBetween);
dayjs.extend(isSameOrBefore);
dayjs.extend(isSameOrAfter);

const props = defineProps({
    currentDate: { type: Object, required: true },
    viewMode: { type: String, required: true }, // 'month', 'week', 'day', 'planning'
    events: { type: Array, required: true },
});

const emit = defineEmits(['event-click', 'date-click', 'event-drop']);

// --- Month View Logic ---
const monthDays = computed(() => {
    if (props.viewMode !== 'month') return [];
    const start = dayjs(props.currentDate).startOf('month').startOf('isoWeek');
    const end = dayjs(props.currentDate).endOf('month').endOf('isoWeek');
    const days = [];
    let current = start;

    while (current.isBefore(end)) {
        days.push({
            date: current,
            isCurrentMonth: current.month() === dayjs(props.currentDate).month(),
            isToday: current.isSame(dayjs(), 'day'),
            events: props.events.filter(e => dayjs(e.start).isSame(current, 'day')),
        });
        current = current.add(1, 'day');
    }
    return days;
});

// --- Week View Logic ---
const weekDays = computed(() => {
    if (props.viewMode !== 'week') return [];
    const start = dayjs(props.currentDate).startOf('isoWeek');
    const days = [];
    for (let i = 0; i < 7; i++) {
        const d = start.add(i, 'day');
        days.push({
            date: d,
            isToday: d.isSame(dayjs(), 'day'),
            events: props.events.filter(e => dayjs(e.start).isSame(d, 'day')),
        });
    }
    return days;
});

const hours = Array.from({ length: 15 }, (_, i) => i + 7); // 7h00 to 21h00

// --- Day View Logic ---
const dayEvents = computed(() => {
    if (props.viewMode !== 'day') return [];
    return props.events.filter(e => dayjs(e.start).isSame(props.currentDate, 'day'));
});

// --- Planning Logic ---
const planningGroups = computed(() => {
    if (props.viewMode !== 'planning') return [];
    const groups = {};
    const sorted = [...props.events].sort((a, b) => new Date(a.start) - new Date(b.start));
    sorted.forEach(event => {
        const d = dayjs(event.start).format('YYYY-MM-DD');
        if (!groups[d]) groups[d] = [];
        groups[d].push(event);
    });
    return Object.keys(groups).map(date => ({
        date,
        label: dayjs(date).format('dddd DD MMMM YYYY'),
        isToday: dayjs(date).isSame(dayjs(), 'day'),
        events: groups[date],
    }));
});

// --- Helpers ---
const getEventStyle = (event, viewType) => {
    const s = dayjs(event.start);
    const startHour = s.hour() + s.minute() / 60;
    const duration = event.duration_minutes || 30;
    
    // Convert to grid rows (1 hour = 4 slots of 15mins if we used css grid, but let's use absolute positioning)
    // 1 hour = 64px height (example)
    const pxPerHour = 60;
    const top = (startHour - 7) * pxPerHour; // Start at 7am
    const height = (duration / 60) * pxPerHour;

    return {
        top: `${top}px`,
        height: `${height}px`,
        left: '4px',
        right: '4px',
        position: 'absolute',
    };
};

// --- Drag & Drop ---
const onDragStart = (e, event) => {
    e.dataTransfer.setData('text/plain', event.id);
    e.dataTransfer.effectAllowed = 'move';
};

const onDrop = (e, date, hour = null) => {
    const eventId = e.dataTransfer.getData('text/plain');
    if (!eventId) return;

    let targetDate = dayjs(date);
    if (hour !== null) {
        targetDate = targetDate.hour(hour).minute(0);
    } else {
        // Just changed day, keep original time
        const originalEvent = props.events.find(ev => ev.id == eventId);
        if (originalEvent) {
            const origD = dayjs(originalEvent.start);
            targetDate = targetDate.hour(origD.hour()).minute(origD.minute());
        }
    }
    
    emit('event-drop', { eventId, newDate: targetDate.format('YYYY-MM-DDTHH:mm') });
};
</script>

<template>
    <div class="flex-1 bg-white flex flex-col h-full min-h-[600px]">
        
        <!-- ================= MONTH VIEW ================= -->
        <div v-if="viewMode === 'month'" class="flex-1 flex flex-col h-full">
            <!-- Headers -->
            <div class="grid grid-cols-7 border-b border-secondary-200 shrink-0">
                <div v-for="day in ['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim']" :key="day" class="px-2 py-3 text-center text-xs font-bold text-secondary-500 uppercase tracking-wider">
                    {{ day }}
                </div>
            </div>
            <!-- Grid -->
            <div class="flex-1 grid grid-cols-7 grid-rows-5 bg-secondary-200 gap-px">
                <div
                    v-for="(day, idx) in monthDays"
                    :key="idx"
                    @click.self="emit('date-click', day.date.format('YYYY-MM-DDTHH:mm'))"
                    @dragover.prevent
                    @drop="onDrop($event, day.date)"
                    class="bg-white p-2 min-h-[120px] transition-colors hover:bg-secondary-50/50 flex flex-col relative"
                >
                    <div class="text-right mb-1">
                        <span
                            class="inline-flex items-center justify-center w-7 h-7 rounded-full text-sm font-semibold cursor-pointer hover:bg-secondary-100"
                            :class="day.isToday ? 'bg-primary-600 text-white hover:bg-primary-700' : (day.isCurrentMonth ? 'text-secondary-900' : 'text-secondary-400')"
                            @click="emit('date-click', day.date.format('YYYY-MM-DDTHH:mm'))"
                        >
                            {{ day.date.date() }}
                        </span>
                    </div>
                    <div class="flex-1 overflow-y-auto space-y-1 no-scrollbar pb-1">
                        <div
                            v-for="event in day.events.sort((a,b) => new Date(a.start) - new Date(b.start))"
                            :key="event.id"
                            draggable="true"
                            @dragstart="onDragStart($event, event)"
                            @click="emit('event-click', event)"
                        >
                            <EventBlock :event="event" viewMode="month" />
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ================= WEEK VIEW ================= -->
        <div v-else-if="viewMode === 'week'" class="flex-1 flex flex-col h-full overflow-hidden">
            <div class="flex border-b border-secondary-200 shrink-0">
                <div class="w-16 shrink-0"></div> <!-- Time column spacer -->
                <div class="flex-1 grid grid-cols-7 divide-x divide-secondary-200">
                    <div v-for="day in weekDays" :key="day.date.format('YYYY-MM-DD')" class="text-center py-3">
                        <p class="text-xs font-semibold text-secondary-500 uppercase">{{ day.date.format('ddd') }}</p>
                        <button
                            @click="emit('date-click', day.date.format('YYYY-MM-DDTHH:mm'))"
                            class="mt-1 inline-flex items-center justify-center w-8 h-8 rounded-full text-sm font-bold transition-colors hover:bg-secondary-100"
                            :class="day.isToday ? 'bg-primary-600 text-white hover:bg-primary-700' : 'text-secondary-900'"
                        >
                            {{ day.date.date() }}
                        </button>
                    </div>
                </div>
            </div>
            
            <div class="flex-1 flex overflow-y-auto relative">
                <!-- Time column -->
                <div class="w-16 shrink-0 relative bg-white z-10 border-r border-secondary-100">
                    <div v-for="h in hours" :key="h" class="h-[60px] relative">
                        <span class="absolute -top-2.5 right-2 text-xs font-medium text-secondary-400">{{ h }}h</span>
                    </div>
                </div>
                <!-- Grid -->
                <div class="flex-1 grid grid-cols-7 divide-x divide-secondary-100 relative bg-secondary-50/30">
                    <!-- Horizontal lines for hours -->
                    <div class="absolute inset-0 pointer-events-none">
                        <div v-for="h in hours" :key="h" class="h-[60px] border-b border-secondary-200/50"></div>
                    </div>
                    
                    <div
                        v-for="day in weekDays"
                        :key="day.date.format('YYYY-MM-DD')"
                        class="relative min-h-[900px]"
                        @dragover.prevent
                    >
                        <!-- Drop zones per hour -->
                        <div
                            v-for="h in hours"
                            :key="h"
                            class="h-[60px] w-full"
                            @click="emit('date-click', day.date.hour(h).minute(0).format('YYYY-MM-DDTHH:mm'))"
                            @drop="onDrop($event, day.date, h)"
                        ></div>
                        
                        <!-- Events -->
                        <div
                            v-for="event in day.events"
                            :key="event.id"
                            :style="getEventStyle(event, 'week')"
                            class="z-20 p-px"
                            draggable="true"
                            @dragstart="onDragStart($event, event)"
                            @click="emit('event-click', event)"
                        >
                            <EventBlock :event="event" viewMode="week" />
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ================= DAY VIEW ================= -->
        <div v-else-if="viewMode === 'day'" class="flex-1 flex flex-col h-full overflow-hidden">
            <div class="flex border-b border-secondary-200 shrink-0">
                <div class="w-16 shrink-0"></div> <!-- Time column spacer -->
                <div class="flex-1 text-center py-4">
                    <p class="text-sm font-bold text-secondary-900 capitalize">{{ dayjs(currentDate).format('dddd DD MMMM YYYY') }}</p>
                </div>
            </div>
            
            <div class="flex-1 flex overflow-y-auto relative">
                <!-- Time column -->
                <div class="w-16 shrink-0 relative bg-white z-10 border-r border-secondary-100">
                    <div v-for="h in hours" :key="h" class="h-[60px] relative">
                        <span class="absolute -top-2.5 right-2 text-xs font-medium text-secondary-400">{{ h }}h</span>
                    </div>
                </div>
                <!-- Grid -->
                <div class="flex-1 relative bg-secondary-50/30" @dragover.prevent>
                    <!-- Horizontal lines for hours -->
                    <div class="absolute inset-0 pointer-events-none">
                        <div v-for="h in hours" :key="h" class="h-[60px] border-b border-secondary-200/50"></div>
                    </div>
                    
                    <!-- Drop zones per hour -->
                    <div
                        v-for="h in hours"
                        :key="h"
                        class="h-[60px] w-full relative z-10"
                        @click="emit('date-click', dayjs(currentDate).hour(h).minute(0).format('YYYY-MM-DDTHH:mm'))"
                        @drop="onDrop($event, currentDate, h)"
                    ></div>

                    <!-- Events -->
                    <div
                        v-for="event in dayEvents"
                        :key="event.id"
                        :style="getEventStyle(event, 'day')"
                        class="z-20 p-px md:w-1/2 lg:w-1/3"
                        draggable="true"
                        @dragstart="onDragStart($event, event)"
                        @click="emit('event-click', event)"
                    >
                        <EventBlock :event="event" viewMode="day" />
                    </div>
                </div>
            </div>
        </div>

        <!-- ================= PLANNING VIEW ================= -->
        <div v-else-if="viewMode === 'planning'" class="flex-1 overflow-y-auto p-4 sm:p-6 bg-secondary-50">
            <div class="max-w-4xl mx-auto">
                <div v-if="!planningGroups.length" class="flex flex-col items-center justify-center py-20 text-secondary-400">
                    <Calendar class="w-16 h-16 mb-4 text-secondary-200" />
                    <p class="text-lg font-medium text-secondary-900">Aucun rendez-vous</p>
                    <p class="text-sm">Il n'y a pas d'événements pour cette période.</p>
                </div>

                <div v-for="group in planningGroups" :key="group.date" class="mb-8">
                    <h3 class="sticky top-0 z-10 bg-secondary-50 py-2 mb-3">
                        <span class="inline-block px-3 py-1 rounded-lg text-sm font-bold shadow-sm"
                            :class="group.isToday ? 'bg-primary-600 text-white' : 'bg-white border border-secondary-200 text-secondary-900 capitalize'">
                            {{ group.label }}
                        </span>
                    </h3>
                    
                    <div class="space-y-3 pl-2 sm:pl-4">
                        <div
                            v-for="event in group.events"
                            :key="event.id"
                            @click="emit('event-click', event)"
                            class="bg-white rounded-xl p-4 border border-secondary-200 shadow-sm hover:shadow-md transition-shadow cursor-pointer flex flex-col sm:flex-row gap-4 sm:items-center relative overflow-hidden"
                        >
                            <!-- Color bar -->
                            <div class="absolute left-0 top-0 bottom-0 w-1.5" :style="{ backgroundColor: event.color.border }"></div>
                            
                            <div class="flex-shrink-0 w-24 sm:text-right pl-2 sm:pl-0">
                                <p class="font-bold text-secondary-900">{{ dayjs(event.start).format('HH:mm') }}</p>
                                <p class="text-xs text-secondary-500">{{ dayjs(event.end).format('HH:mm') }}</p>
                            </div>
                            
                            <div class="flex-1 min-w-0">
                                <p class="text-base font-bold text-secondary-900 truncate">{{ event.patient }}</p>
                                <div class="flex flex-wrap items-center gap-2 mt-1 text-sm text-secondary-600">
                                    <span class="flex items-center gap-1"><User class="w-3.5 h-3.5"/> Dr. {{ event.medecin }}</span>
                                    <span v-if="event.type_consultation">• {{ event.type_consultation }}</span>
                                </div>
                            </div>
                            
                            <div class="flex-shrink-0">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold border"
                                    :style="{ backgroundColor: event.color.bg, color: event.color.text, borderColor: event.color.border }">
                                    {{ event.statut }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>
</template>

<style scoped>
.no-scrollbar::-webkit-scrollbar {
    display: none;
}
.no-scrollbar {
    -ms-overflow-style: none;
    scrollbar-width: none;
}
</style>
