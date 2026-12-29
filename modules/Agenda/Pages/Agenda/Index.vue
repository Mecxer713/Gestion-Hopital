<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import { computed, ref, watch, onMounted } from 'vue';
import { peut } from '@/droits';
import axios from 'axios';
import dayjs from 'dayjs';

import CalendarToolbar from '@modules/Agenda/Components/Calendar/CalendarToolbar.vue';
import CalendarView from '@modules/Agenda/Components/Calendar/CalendarView.vue';
import EventModal from '@modules/Agenda/Components/Calendar/EventModal.vue';

const props = defineProps({
    events: Array,
    medecins: Array,
    patients: Array,
    statuts: Array,
    filters: Object,
});

// State
const currentDate = ref(dayjs().format('YYYY-MM-DD'));
const viewMode = ref('month');
const currentEvents = ref(props.events);
const filters = ref({
    medecin_id: props.filters?.medecin_id || '',
    statut: props.filters?.statut || '',
});

// Modal state
const modalOpen = ref(false);
const selectedEvent = ref(null);
const initialDateForCreate = ref(null);

// Jours affichés dans la vue choisie
const periode = () => {
    let start, end;
    const d = dayjs(currentDate.value);
    
    if (viewMode.value === 'month') {
        start = d.startOf('month').startOf('isoWeek').format('YYYY-MM-DD');
        end = d.endOf('month').endOf('isoWeek').format('YYYY-MM-DD');
    } else if (viewMode.value === 'week') {
        start = d.startOf('isoWeek').format('YYYY-MM-DD');
        end = d.endOf('isoWeek').format('YYYY-MM-DD');
    } else if (viewMode.value === 'day') {
        start = d.format('YYYY-MM-DD');
        end = d.format('YYYY-MM-DD');
    } else {
        // Planning (default to current month)
        start = d.startOf('month').format('YYYY-MM-DD');
        end = d.endOf('month').format('YYYY-MM-DD');
    }
    return { start, end };
};
const excel = computed(() => (peut('RENDEZVOUS:EXPORT') ? route('rendezvous.index', { ...periode(), medecin_id: filters.value.medecin_id || undefined, statut: filters.value.statut || undefined, excel: 1 }) : undefined));

// Fetch events from server via AJAX when date or filters change
const fetchEvents = async () => {
    try {
        const res = await axios.get(route('rendezvous.events'), {
            params: {
                ...periode(),
                medecin_id: filters.value.medecin_id,
                statut: filters.value.statut,
            }
        });
        currentEvents.value = res.data;
    } catch (e) {
        console.error('Error fetching events:', e);
    }
};

// Watchers for refetching
watch([currentDate, viewMode, filters], () => {
    fetchEvents();
}, { deep: true });

// Toolbar Actions
const goPrev = () => {
    const d = dayjs(currentDate.value);
    if (viewMode.value === 'month') currentDate.value = d.subtract(1, 'month').format('YYYY-MM-DD');
    else if (viewMode.value === 'week') currentDate.value = d.subtract(1, 'week').format('YYYY-MM-DD');
    else currentDate.value = d.subtract(1, 'day').format('YYYY-MM-DD');
};

const goNext = () => {
    const d = dayjs(currentDate.value);
    if (viewMode.value === 'month') currentDate.value = d.add(1, 'month').format('YYYY-MM-DD');
    else if (viewMode.value === 'week') currentDate.value = d.add(1, 'week').format('YYYY-MM-DD');
    else currentDate.value = d.add(1, 'day').format('YYYY-MM-DD');
};

const goToday = () => {
    currentDate.value = dayjs().format('YYYY-MM-DD');
};

// Calendar Interactions
const handleEventClick = (event) => {
    selectedEvent.value = event;
    initialDateForCreate.value = null;
    modalOpen.value = true;
};

const handleDateClick = (dateStr) => {
    selectedEvent.value = null;
    initialDateForCreate.value = dateStr;
    modalOpen.value = true;
};

const handleEventDrop = async ({ eventId, newDate }) => {
    // Optimistic UI update
    const event = currentEvents.value.find(e => e.id == eventId);
    if (event) {
        const duration = dayjs(event.end).diff(dayjs(event.start));
        event.start = newDate;
        event.end = dayjs(newDate).add(duration, 'millisecond').format('YYYY-MM-DDTHH:mm');
    }

    // Server request
    try {
        await axios.patch(route('rendezvous.move', eventId), {
            date_heure: newDate,
        });
        fetchEvents();
    } catch (e) {
        if (e.response?.status === 422) alert(e.response.data.message);
        fetchEvents(); // revert on error
    }
};

const refreshData = () => {
    fetchEvents();
};

</script>

<template>
    <Head title="Agenda" />

    <AuthenticatedLayout>
        <!-- The calendar wants to take full height, so we use a flex container -->
        <div class="h-[calc(100vh-64px)] flex flex-col p-4 md:p-6 bg-secondary-50/50">
            
            <div class="flex-1 bg-white rounded-2xl shadow-sm border border-secondary-200 overflow-hidden flex flex-col">
                <!-- Toolbar -->
                <CalendarToolbar
                    :currentDate="currentDate"
                    :viewMode="viewMode"
                    :medecins="medecins"
                    :statuts="statuts"
                    :filters="filters"
                    :excel="excel"
                    @update:viewMode="viewMode = $event"
                    @update:filters="filters = $event"
                    @prev="goPrev"
                    @next="goNext"
                    @today="goToday"
                />

                <!-- Calendar Content -->
                <CalendarView
                    :currentDate="currentDate"
                    :viewMode="viewMode"
                    :events="currentEvents"
                    @event-click="handleEventClick"
                    @date-click="handleDateClick"
                    @event-drop="handleEventDrop"
                />
            </div>

            <!-- Event Modal -->
            <EventModal
                :show="modalOpen"
                :event="selectedEvent"
                :initialDate="initialDateForCreate"
                :patients="patients"
                :medecins="medecins"
                :statuts="statuts"
                @close="modalOpen = false"
                @saved="refreshData"
                @deleted="refreshData"
            />

        </div>
    </AuthenticatedLayout>
</template>
