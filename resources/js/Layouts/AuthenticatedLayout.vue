<script setup>
import { ref } from 'vue';
import AppSidebar from '@/Components/AppSidebar.vue';
import AppHeader from '@/Components/AppHeader.vue';
import ToastNotification from '@/Components/ToastNotification.vue';
import { usePage } from '@inertiajs/vue3';

const page = usePage();
</script>

<template>
    <div class="min-h-screen bg-secondary-50 text-secondary-900 font-sans antialiased lg:flex">
        <!-- Sidebar -->
        <AppSidebar class="hidden lg:block" />

        <!-- Main Content Area -->
        <div class="flex-1 lg:ml-[290px] flex flex-col min-h-screen transition-all duration-300 ease-in-out">
            <!-- Header -->
            <AppHeader :user="$page.props.auth.user" />

            <!-- Page Content -->
            <main class="flex-1 p-4 md:p-6 2xl:p-10 mx-auto max-w-screen-2xl w-full">
                <!-- Freemium Banner -->
                <div v-if="!$page.props.licenseInfo.has_license" class="mb-6 rounded-xl bg-orange-50 p-4 border border-orange-200">
                    <div class="flex">
                        <div class="flex-shrink-0">
                            <svg class="h-5 w-5 text-orange-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M8.485 2.495c.673-1.167 2.357-1.167 3.03 0l6.28 10.875c.673 1.167-.17 2.625-1.516 2.625H3.72c-1.347 0-2.189-1.458-1.515-2.625L8.485 2.495zM10 5a.75.75 0 01.75.75v3.5a.75.75 0 01-1.5 0v-3.5A.75.75 0 0110 5zm0 9a1 1 0 100-2 1 1 0 000 2z" clip-rule="evenodd" />
                            </svg>
                        </div>
                        <div class="ml-3">
                            <h3 class="text-sm font-medium text-orange-800">Mode gratuit actif : {{ $page.props.licenseInfo.used }} / {{ $page.props.licenseInfo.limit }} consultations utilisées</h3>
                            <div class="mt-2 text-sm text-orange-700">
                                <p>Vous n'avez pas de licence active. L'accès sera bloqué lorsque la limite de {{ $page.props.licenseInfo.limit }} consultations sera atteinte. Veuillez activer une licence pour utiliser l'application sans limite.</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Page Heading -->
                <header class="mb-6" v-if="$slots.header">
                    <slot name="header" />
                </header>
                
                <div class="relative">
                    <Transition
                        mode="out-in"
                        enter-active-class="transition-all duration-300 ease-out"
                        enter-from-class="opacity-0 translate-y-4"
                        enter-to-class="opacity-100 translate-y-0"
                        leave-active-class="transition-all duration-200 ease-in"
                        leave-from-class="opacity-100 translate-y-0"
                        leave-to-class="opacity-0 -translate-y-4"
                    >
                        <!-- Le slot par défaut contient la page -->
                        <div :key="$page.url">
                            <slot />
                        </div>
                    </Transition>
                </div>
            </main>
        </div>
        
        <!-- Toast Notification Global -->
        <ToastNotification />
    </div>
</template>
