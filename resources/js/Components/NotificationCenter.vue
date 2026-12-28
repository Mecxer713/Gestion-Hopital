<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { ref, onMounted, onBeforeUnmount, computed } from 'vue';
import { Bell, X, Check, Calendar, Clock, AlertCircle } from 'lucide-vue-next';
import { router, usePage } from '@inertiajs/vue3';
import { peutRoute, peutUrl } from '@/droits';
import { dateHeure } from '@/format';
import { useI18n } from 'vue-i18n';
import axios from 'axios';

const notifications = ref([]);
const urgentCount = ref(0);
const showDropdown = ref(false);
const isLoading = ref(false);
const readIds = ref(new Set());
let pollInterval = null;

const { t, locale } = useI18n({ useScope: 'global' });

const unreadNotifications = computed(() =>
    notifications.value.filter(n => !readIds.value.has(n.id))
);
const avis = ref([]);
const totalAvis = ref(0);
const unreadCount = computed(() => unreadNotifications.value.length + totalAvis.value);

const chargerAvis = async () => {
    try {
        const { data } = await axios.get(route('notifications.index'));
        avis.value = data.avis;
        totalAvis.value = data.total;
    } catch { /* nouvel essai dans une minute */ }
};
const ouvrirAvis = async (a) => {
    await axios.post(route('notifications.lire'), { id: a.id });
    chargerAvis();
    if (a.url && peutUrl(a.url)) { showDropdown.value = false; router.visit(a.url); }
};

const page = usePage();

const fetchNotifications = async () => {
    chargerAvis();
    // Module Agenda désactivé : rien à demander.
    if (!route().has('rendezvous.notifications')) return;

    // Si SuperAdmin sans hôpital sélectionné, ne pas faire la requête
    if (page.props.auth?.user?.is_super_admin && !page.props.auth?.tenant?.selected_id) {
        notifications.value = [];
        urgentCount.value = 0;
        return;
    }

    try {
        isLoading.value = true;
        const res = await axios.get(route('rendezvous.notifications'));
        notifications.value = res.data.notifications || [];
        urgentCount.value = res.data.count || 0;
    } catch (e) {
        // Silent fail
    } finally {
        isLoading.value = false;
    }
};

const markAsRead = (id) => {
    readIds.value.add(id);
};

const markAllRead = () => {
    if (totalAvis.value) axios.post(route('notifications.lire')).then(chargerAvis);
    notifications.value.forEach(n => readIds.value.add(n.id));
};

const closeOnOutsideClick = (e) => {
    if (!e.target.closest('#notification-center')) {
        showDropdown.value = false;
    }
};

onMounted(() => {
    fetchNotifications();
    // Poll every 60s
    pollInterval = setInterval(fetchNotifications, 60000);
    document.addEventListener('click', closeOnOutsideClick);
});

onBeforeUnmount(() => {
    clearInterval(pollInterval);
    document.removeEventListener('click', closeOnOutsideClick);
});

const getUrgencyClass = (n) => {
    if (n.urgent) return 'bg-danger-50 border-l-2 border-danger-400';
    return 'hover:bg-secondary-50';
};
</script>

<template>
    <div id="notification-center" class="relative">
        <!-- Bell Button -->
        <button
            @click.stop="showDropdown = !showDropdown; if(showDropdown) fetchNotifications()"
            class="relative flex items-center justify-center h-9 w-9 rounded-xl text-secondary-500 hover:bg-secondary-100 hover:text-secondary-700 transition-all"
            :title="t('notifications.title')"
        >
            <Bell class="w-5 h-5" />

            <!-- Badge -->
            <Transition
                enter-active-class="transition-all duration-200 ease-out"
                enter-from-class="opacity-0 scale-75"
                enter-to-class="opacity-100 scale-100"
                leave-to-class="opacity-0 scale-75"
            >
                <span
                    v-if="unreadCount > 0"
                    class="absolute -top-1 -right-1 flex items-center justify-center min-w-[18px] h-[18px] px-1 rounded-full text-[10px] font-bold text-white shadow-sm"
                    :class="urgentCount > 0 ? 'bg-danger-500 animate-pulse' : 'bg-primary-500'"
                >
                    {{ unreadCount > 9 ? '9+' : unreadCount }}
                </span>
            </Transition>
        </button>

        <!-- Dropdown -->
        <Transition
            enter-active-class="transition-all duration-200 ease-out"
            enter-from-class="opacity-0 scale-95 translate-y-1"
            enter-to-class="opacity-100 scale-100 translate-y-0"
            leave-active-class="transition-all duration-150 ease-in"
            leave-from-class="opacity-100 scale-100 translate-y-0"
            leave-to-class="opacity-0 scale-95 translate-y-1"
        >
            <div
                v-if="showDropdown"
                class="absolute right-0 top-full mt-2 w-80 bg-white rounded-2xl shadow-soft-lg border border-secondary-200 z-50 overflow-hidden"
            >
                <!-- Header -->
                <div class="flex items-center justify-between px-4 py-3 border-b border-secondary-100 bg-secondary-50/50">
                    <div class="flex items-center gap-2">
                        <Bell class="w-4 h-4 text-primary-600" />
                        <span class="text-sm font-bold text-secondary-900">{{ t('notifications.title') }}</span>
                        <span v-if="unreadCount > 0" class="inline-flex items-center px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-primary-100 text-primary-700">
                            {{ unreadCount }}
                        </span>
                    </div>
                    <div class="flex items-center gap-1">
                        <button
                            v-if="unreadCount > 0"
                            @click="markAllRead"
                            class="text-xs text-primary-600 hover:text-primary-800 font-semibold transition-colors"
                        >
                            {{ t('notifications.read_all') }}
                        </button>
                        <button @click="showDropdown = false" class="p-1 rounded-lg text-secondary-400 hover:text-secondary-600 hover:bg-secondary-100 transition-colors">
                            <X class="w-3.5 h-3.5" />
                        </button>
                    </div>
                </div>

                <!-- Messages du logiciel : résultat validé, ordonnance à préparer, congé accordé... -->
                <ul v-if="avis.length" class="max-h-72 overflow-y-auto divide-y divide-secondary-50 border-b border-secondary-100">
                    <li v-for="a in avis" :key="a.id">
                        <button type="button" class="block w-full px-4 py-3 text-left hover:bg-secondary-50" :class="{ 'border-l-2 border-danger-400 bg-danger-50': a.urgent }" @click="ouvrirAvis(a)">
                            <span class="block text-sm font-semibold text-secondary-900">{{ a.titre }}</span>
                            <span class="block text-xs text-secondary-600">{{ a.texte }}</span>
                            <span class="block text-xs text-secondary-400">{{ dateHeure(a.date) }}</span>
                        </button>
                    </li>
                </ul>

                <!-- Loading -->
                <div v-if="isLoading" class="flex items-center justify-center py-8">
                    <div class="w-5 h-5 border-2 border-primary-400 border-t-transparent rounded-full animate-spin"></div>
                </div>

                <!-- Notification list -->
                <div v-else-if="notifications.length" class="max-h-80 overflow-y-auto divide-y divide-secondary-50">
                    <div
                        v-for="n in notifications"
                        :key="n.id"
                        @click="markAsRead(n.id)"
                        class="px-4 py-3 cursor-pointer transition-colors"
                        :class="[getUrgencyClass(n), readIds.has(n.id) ? 'opacity-60' : '']"
                    >
                        <div class="flex items-start gap-3">
                            <!-- Color dot -->
                            <div
                                class="flex-shrink-0 w-2 h-2 rounded-full mt-1.5"
                                :style="{ backgroundColor: n.color.border }"
                            ></div>

                            <div class="flex-1 min-w-0">
                                <div class="flex items-center justify-between gap-2">
                                    <p class="text-sm font-semibold text-secondary-900 truncate">{{ n.patient }}</p>
                                    <span v-if="n.urgent" class="flex-shrink-0 text-[10px] font-bold text-danger-600 bg-danger-50 px-1.5 py-0.5 rounded-full">
                                        {{ t('common.urgent') }}
                                    </span>
                                </div>
                                <p class="text-xs text-secondary-500 mt-0.5 flex items-center gap-1">
                                    <Clock class="w-3 h-3" />
                                    {{ n.label }} · Dr. {{ n.medecin }}
                                </p>
                                <p class="text-xs text-secondary-400 mt-0.5">{{ n.date_heure }}</p>
                            </div>

                            <!-- Mark read -->
                            <button
                                v-if="!readIds.has(n.id)"
                                @click.stop="markAsRead(n.id)"
                                class="flex-shrink-0 p-1 rounded-lg text-secondary-300 hover:text-success-600 hover:bg-success-50 transition-colors"
                            >
                                <Check class="w-3.5 h-3.5" />
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Empty state -->
                <div v-else-if="!avis.length" class="flex flex-col items-center justify-center py-10 text-secondary-400">
                    <Calendar class="w-8 h-8 mb-2 text-secondary-200" />
                    <p class="text-sm font-medium text-secondary-500">{{ t('notifications.no_appointments_24h') }}</p>
                    <p class="text-xs text-secondary-400 mt-0.5">{{ t('notifications.quiet_day') }}</p>
                </div>

                <!-- Footer -->
                <div v-if="peutRoute('rendezvous.index')" class="px-4 py-2.5 border-t border-secondary-100 bg-secondary-50/30">
                    <a
                        :href="route('rendezvous.index')"
                        class="flex items-center justify-center gap-1.5 text-xs font-semibold text-primary-600 hover:text-primary-800 transition-colors"
                    >
                        <Calendar class="w-3.5 h-3.5" />
                        {{ t('notifications.view_full_calendar') }}
                    </a>
                </div>
            </div>
        </Transition>
    </div>
</template>
