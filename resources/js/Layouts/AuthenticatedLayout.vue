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
