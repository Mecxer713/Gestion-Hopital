<!-- @author Mecxer Inc. | © 2026 Mecxer Inc. -->
<script setup>
import { ref, computed } from 'vue';
import AppSidebar from '@/Components/AppSidebar.vue';
import AppHeader from '@/Components/AppHeader.vue';
import ToastNotification from '@/Components/ToastNotification.vue';
import TenantSelectionModal from '@/Components/TenantSelectionModal.vue';
import { usePage, Link } from '@inertiajs/vue3';
import { AlertTriangle, KeyRound, X } from 'lucide-vue-next';
import { provide } from 'vue';

const page = usePage();
const bannerDismissed = ref(false);
const menuOuvert = ref(false); // téléphone et tablette

const localShowTenantModal = ref(false);
const intendedTenantUrl = ref('');

const handleTenantModalClose = () => {
    localShowTenantModal.value = false;
    if (page.props.show_tenant_modal) {
        import('@inertiajs/vue3').then(({ router }) => {
            router.get(route('dashboard'));
        });
    }
};

provide('requestTenantSelection', (url) => {
    intendedTenantUrl.value = url;
    localShowTenantModal.value = true;
});

const licenseInfo = computed(() => page.props.licenseInfo);
const usagePercent = computed(() => {
    if (!licenseInfo.value?.limit) return 0;
    return Math.min(100, Math.round((licenseInfo.value.used / licenseInfo.value.limit) * 100));
});

// Alerte à 90 % des limites de la licence. L'enregistrement d'un patient n'est jamais bloqué.
const limites = computed(() => Object.entries(licenseInfo.value?.usage || {})
    .filter(([, u]) => u.limite && u.utilise >= u.limite * 0.9)
    .map(([nom, u]) => (nom === 'patients' ? `${u.utilise} dossiers de patients sur ${u.limite}` : `${u.utilise} comptes sur ${u.limite}`)));

const bannerColor = computed(() => {
    if (usagePercent.value >= 90) return 'danger';
    if (usagePercent.value >= 70) return 'warning';
    return 'info';
});
</script>

<template>
    <div class="min-h-screen bg-secondary-50 text-secondary-900 font-sans antialiased lg:flex">
        <!-- Sidebar -->
        <AppSidebar :class="{ 'hidden lg:flex': !menuOuvert }" />
        <div v-if="menuOuvert" class="fixed inset-0 z-30 bg-secondary-900/50 lg:hidden" @click="menuOuvert = false"></div>

        <!-- Main Content Area -->
        <div class="flex-1 lg:ml-[272px] flex flex-col min-h-screen transition-all duration-300 ease-in-out">
            <!-- Header -->
            <AppHeader :user="$page.props.auth.user" :menu-ouvert="menuOuvert" @menu="menuOuvert = !menuOuvert" />

            <!-- Page Content -->
            <main class="flex-1 p-4 md:p-6 2xl:p-8 mx-auto max-w-screen-2xl w-full">

                <!-- Freemium Banner -->
                <Transition
                    enter-active-class="transition-all duration-300 ease-out"
                    enter-from-class="opacity-0 -translate-y-2 max-h-0"
                    enter-to-class="opacity-100 translate-y-0 max-h-40"
                    leave-active-class="transition-all duration-200 ease-in"
                    leave-from-class="opacity-100 translate-y-0 max-h-40"
                    leave-to-class="opacity-0 -translate-y-2 max-h-0"
                >
                    <div
                        v-if="!licenseInfo?.has_license && !bannerDismissed"
                        class="mb-5 rounded-2xl border overflow-hidden"
                        :class="{
                            'bg-danger-50 border-danger-200': bannerColor === 'danger',
                            'bg-warning-50 border-warning-200': bannerColor === 'warning',
                            'bg-info-50 border-info-200': bannerColor === 'info',
                        }"
                    >
                        <div class="px-4 py-3 flex items-start gap-3">
                            <div class="flex-shrink-0 mt-0.5">
                                <AlertTriangle
                                    class="h-5 w-5"
                                    :class="{
                                        'text-danger-500': bannerColor === 'danger',
                                        'text-warning-500': bannerColor === 'warning',
                                        'text-info-500': bannerColor === 'info',
                                    }"
                                />
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center justify-between gap-2">
                                    <h3
                                        class="text-sm font-semibold"
                                        :class="{
                                            'text-danger-700': bannerColor === 'danger',
                                            'text-warning-700': bannerColor === 'warning',
                                            'text-info-700': bannerColor === 'info',
                                        }"
                                    >
                                        Mode gratuit —
                                        {{ licenseInfo?.used }} / {{ licenseInfo?.limit }} consultations utilisées
                                        ({{ usagePercent }}%)
                                    </h3>
                                    <div class="flex items-center gap-2 flex-shrink-0">
                                        <Link
                                            :href="route('license.index')"
                                            class="inline-flex items-center gap-1.5 text-xs font-semibold px-3 py-1.5 rounded-lg text-white shadow-sm transition-colors"
                                            :class="{
                                                'bg-danger-600 hover:bg-danger-700': bannerColor === 'danger',
                                                'bg-warning-600 hover:bg-warning-700': bannerColor === 'warning',
                                                'bg-info-600 hover:bg-info-700': bannerColor === 'info',
                                            }"
                                        >
                                            <KeyRound class="w-3.5 h-3.5" />
                                            Activer la licence
                                        </Link>
                                        <button
                                            @click="bannerDismissed = true"
                                            class="text-secondary-400 hover:text-secondary-600 transition-colors"
                                        >
                                            <X class="w-4 h-4" />
                                        </button>
                                    </div>
                                </div>

                                <!-- Progress bar -->
                                <div class="mt-2 w-full bg-white/60 rounded-full h-1.5 overflow-hidden">
                                    <div
                                        class="h-1.5 rounded-full transition-all duration-700 ease-out"
                                        :class="{
                                            'bg-danger-500': bannerColor === 'danger',
                                            'bg-warning-500': bannerColor === 'warning',
                                            'bg-info-500': bannerColor === 'info',
                                        }"
                                        :style="{ width: usagePercent + '%' }"
                                    ></div>
                                </div>
                                <p
                                    class="mt-1 text-xs"
                                    :class="{
                                        'text-danger-600': bannerColor === 'danger',
                                        'text-warning-600': bannerColor === 'warning',
                                        'text-info-600': bannerColor === 'info',
                                    }"
                                >
                                    L'accès sera bloqué après {{ licenseInfo?.limit }} consultations sans licence active.
                                </p>
                            </div>
                        </div>
                    </div>
                </Transition>

                <p v-if="limites.length" class="no-print mb-5 rounded-2xl border border-warning-200 bg-warning-50 px-4 py-3 text-sm text-warning-700">
                    Votre licence arrive à sa limite : {{ limites.join(', ') }}.
                    <Link :href="route('license.index')" class="font-semibold underline">Voir la licence</Link>
                </p>

                <!-- Page Heading -->
                <header class="mb-5" v-if="$slots.header">
                    <slot name="header" />
                </header>

                <!-- Page Content with transition -->
                <div class="relative">
                    <Transition
                        mode="out-in"
                        enter-active-class="transition-all duration-300 ease-out"
                        enter-from-class="opacity-0 translate-y-3"
                        enter-to-class="opacity-100 translate-y-0"
                        leave-active-class="transition-all duration-200 ease-in"
                        leave-from-class="opacity-100 translate-y-0"
                        leave-to-class="opacity-0 -translate-y-2"
                    >
                        <!-- Le chemin seul : filtrer une liste ne doit pas recréer la page ni perdre la saisie. -->
                        <div :key="$page.url.split('?')[0]">
                            <slot />
                        </div>
                    </Transition>
                </div>
            </main>
        </div>

        <!-- Toast Notification Global -->
        <ToastNotification />
        
        <!-- Tenant Selection Modal -->
        <TenantSelectionModal :show="$page.props.show_tenant_modal || localShowTenantModal" :intended-url="intendedTenantUrl" @close="handleTenantModalClose" />
    </div>
</template>
